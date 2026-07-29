import { promises as fs } from "node:fs";
import path from "node:path";
import { fileURLToPath } from "node:url";

import { scanPaths } from "./secret-scan.mjs";

const scriptDirectory = path.dirname(fileURLToPath(import.meta.url));
const projectRoot = path.resolve(scriptDirectory, "..");
const releaseRoot = path.resolve(projectRoot, "release");
const publicRelease = path.join(releaseRoot, "public_html");
const privateAppRelease = path.join(releaseRoot, "tijarat-private", "app");

function assertSafeReleasePath() {
  if (path.dirname(releaseRoot) !== projectRoot || path.basename(releaseRoot) !== "release") {
    throw new Error("Refusing to prepare an unexpected release path.");
  }
}

async function requireFile(filePath) {
  const stat = await fs.stat(filePath).catch(() => null);
  if (!stat?.isFile())
    throw new Error(`Required release file is missing: ${path.relative(projectRoot, filePath)}`);
}

async function ensureForbiddenFilesAreAbsent() {
  const forbiddenNames = new Set(["tijarat-config.php", ".env"]);
  const forbiddenExtensions = new Set([".jsonl", ".secret", ".secrets"]);
  const pending = [releaseRoot];
  while (pending.length > 0) {
    const directory = pending.pop();
    const entries = await fs.readdir(directory, { withFileTypes: true });
    for (const entry of entries) {
      const target = path.join(directory, entry.name);
      if (entry.isSymbolicLink())
        throw new Error(`Release contains a symlink: ${path.relative(projectRoot, target)}`);
      if (entry.isDirectory()) {
        if (["node_modules", ".git", "rate-limits", "tests"].includes(entry.name)) {
          throw new Error(
            `Release contains a forbidden directory: ${path.relative(projectRoot, target)}`,
          );
        }
        pending.push(target);
        continue;
      }
      if (forbiddenNames.has(entry.name) || forbiddenExtensions.has(path.extname(entry.name))) {
        throw new Error(`Release contains a forbidden file: ${path.relative(projectRoot, target)}`);
      }
    }
  }
}

async function main() {
  assertSafeReleasePath();
  await requireFile(path.join(projectRoot, "dist", "index.html"));
  await requireFile(path.join(projectRoot, "backend", "app", "bootstrap.php"));

  await fs.rm(releaseRoot, { recursive: true, force: true });
  await fs.mkdir(privateAppRelease, { recursive: true });

  await fs.cp(path.join(projectRoot, "dist"), publicRelease, { recursive: true, force: true });
  await fs.cp(path.join(projectRoot, "backend", "app"), privateAppRelease, {
    recursive: true,
    force: true,
  });
  await fs.cp(
    path.join(projectRoot, "backend", "knowledge"),
    path.join(privateAppRelease, "knowledge"),
    {
      recursive: true,
      force: true,
    },
  );
  await fs.cp(
    path.join(projectRoot, "backend", "schemas"),
    path.join(privateAppRelease, "schemas"),
    {
      recursive: true,
      force: true,
    },
  );
  await fs.copyFile(
    path.join(projectRoot, "deployment", "RELEASE_CHECKLIST.md"),
    path.join(releaseRoot, "DEPLOYMENT_CHECKLIST.md"),
  );

  for (const required of [
    "public_html/index.html",
    "public_html/.htaccess",
    "public_html/api/.htaccess",
    "public_html/api/bootstrap.php",
    "public_html/api/chat.php",
    "public_html/api/lead.php",
    "public_html/api/health.php",
    "tijarat-private/app/bootstrap.php",
    "tijarat-private/app/knowledge/services.json",
    "tijarat-private/app/schemas/assistant-response.schema.json",
  ]) {
    await requireFile(path.join(releaseRoot, required));
  }

  await ensureForbiddenFilesAreAbsent();
  const findings = await scanPaths(["release"], { releaseMode: true });
  if (findings.length > 0) {
    for (const finding of findings) console.error(`- ${finding.file}: ${finding.rule}`);
    throw new Error(`Release secret scan failed with ${findings.length} finding(s).`);
  }

  console.log("Release created safely at release/.");
  console.log(
    "Secret scan passed; no config, runtime data, tests, dependencies, or Git metadata were copied.",
  );
}

await main();
