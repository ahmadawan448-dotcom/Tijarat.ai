import { promises as fs } from "node:fs";
import path from "node:path";
import { fileURLToPath } from "node:url";

const SCRIPT_DIRECTORY = path.dirname(fileURLToPath(import.meta.url));
const PROJECT_ROOT = path.resolve(SCRIPT_DIRECTORY, "..");
const PLACEHOLDERS = new Set([
  "PASTE_KEY_ON_SERVER_ONLY",
  "SET_SUPPORTED_MODEL_NAME",
  "GENERATE_A_LONG_RANDOM_VALUE",
  "YOUR_REAL_SERVER_SIDE_KEY",
  "A_RESPONSES_API_COMPATIBLE_MODEL",
]);
const SKIPPED_DIRECTORIES = new Set(["node_modules", ".git"]);
const BINARY_EXTENSIONS = new Set([
  ".ico",
  ".png",
  ".jpg",
  ".jpeg",
  ".gif",
  ".webp",
  ".woff",
  ".woff2",
  ".zip",
]);

const CONTENT_RULES = [
  { name: "OpenAI project key", pattern: /sk-proj-[A-Za-z0-9_-]{40,}/g },
  { name: "OpenAI secret key", pattern: /sk-[A-Za-z0-9_-]{40,}/g },
  {
    name: "private key material",
    pattern: /-----BEGIN (?:RSA |EC |OPENSSH )?PRIVATE KEY-----/g,
  },
];

function relative(filePath) {
  return path.relative(PROJECT_ROOT, filePath).split(path.sep).join("/");
}

function isPlaceholder(value) {
  return PLACEHOLDERS.has(value) || value.startsWith("/secure/private/path/");
}

function inspectAssignments(text, findings, filePath) {
  const assignmentPattern =
    /['"](OPENAI_API_KEY|RATE_LIMIT_SECRET)['"]\s*(?:=>|:)\s*['"]([^'"]+)['"]/g;
  for (const match of text.matchAll(assignmentPattern)) {
    const [, key, value] = match;
    if (isPlaceholder(value)) continue;
    if (key === "OPENAI_API_KEY" && value.length >= 20) {
      findings.push({
        file: relative(filePath),
        rule: "non-placeholder AI provider key assignment",
      });
    }
    if (key === "RATE_LIMIT_SECRET" && value.length >= 32) {
      findings.push({ file: relative(filePath), rule: "non-placeholder rate-limit secret" });
    }
  }
}

async function collectFiles(targetPath, files) {
  let stat;
  try {
    stat = await fs.lstat(targetPath);
  } catch (error) {
    if (error?.code === "ENOENT") return;
    throw error;
  }

  if (stat.isSymbolicLink()) {
    files.push({ path: targetPath, symlink: true });
    return;
  }
  if (stat.isFile()) {
    files.push({ path: targetPath, symlink: false });
    return;
  }
  if (!stat.isDirectory()) return;

  if (SKIPPED_DIRECTORIES.has(path.basename(targetPath))) return;
  const entries = await fs.readdir(targetPath, { withFileTypes: true });
  for (const entry of entries) {
    await collectFiles(path.join(targetPath, entry.name), files);
  }
}

export async function scanPaths(targets, { releaseMode = false } = {}) {
  const files = [];
  for (const target of targets) {
    await collectFiles(path.resolve(PROJECT_ROOT, target), files);
  }

  const findings = [];
  for (const item of files) {
    const filePath = item.path;
    const fileName = path.basename(filePath).toLowerCase();
    const normalized = relative(filePath).toLowerCase();

    if (item.symlink) {
      if (releaseMode) findings.push({ file: relative(filePath), rule: "release symlink" });
      continue;
    }

    if (
      fileName === "tijarat-config.php" ||
      fileName.endsWith(".jsonl") ||
      fileName.endsWith(".secret") ||
      fileName.endsWith(".secrets") ||
      (releaseMode && normalized.includes("/rate-limits/"))
    ) {
      findings.push({ file: relative(filePath), rule: "forbidden private/runtime file" });
      continue;
    }

    if (BINARY_EXTENSIONS.has(path.extname(fileName))) continue;

    let text;
    try {
      text = await fs.readFile(filePath, "utf8");
    } catch {
      findings.push({ file: relative(filePath), rule: "unreadable text file" });
      continue;
    }

    for (const rule of CONTENT_RULES) {
      rule.pattern.lastIndex = 0;
      if (rule.pattern.test(text)) findings.push({ file: relative(filePath), rule: rule.name });
    }
    inspectAssignments(text, findings, filePath);
  }

  return findings.filter(
    (finding, index, all) =>
      all.findIndex(
        (candidate) => candidate.file === finding.file && candidate.rule === finding.rule,
      ) === index,
  );
}

async function main() {
  const args = process.argv.slice(2);
  const releaseModeIndex = args.indexOf("--release");
  const releaseMode = releaseModeIndex !== -1;
  if (releaseMode) args.splice(releaseModeIndex, 1);
  const targets = args.length > 0 ? args : ["deployment", "public", "src", "backend", "scripts"];
  const findings = await scanPaths(targets, { releaseMode });

  if (findings.length > 0) {
    console.error(`Secret scan failed with ${findings.length} finding(s):`);
    for (const finding of findings) console.error(`- ${finding.file}: ${finding.rule}`);
    process.exitCode = 1;
    return;
  }

  console.log(`Secret scan passed for ${targets.length} path(s).`);
}

if (process.argv[1] && path.resolve(process.argv[1]) === fileURLToPath(import.meta.url)) {
  await main();
}
