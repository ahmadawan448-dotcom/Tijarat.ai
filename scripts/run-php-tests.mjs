import { spawnSync } from "node:child_process";
import fs from "node:fs";
import path from "node:path";
import { fileURLToPath } from "node:url";

const projectRoot = path.resolve(path.dirname(fileURLToPath(import.meta.url)), "..");
const candidates = [
  process.env.PHP_BINARY,
  "php",
  process.platform === "win32" ? "C:\\xampp\\php\\php.exe" : undefined,
].filter(Boolean);

for (const candidate of candidates) {
  if (path.isAbsolute(candidate) && !fs.existsSync(candidate)) continue;
  const result = spawnSync(candidate, ["backend/tests/run.php"], {
    cwd: projectRoot,
    stdio: "inherit",
    shell: false,
  });
  if (result.error?.code === "ENOENT") continue;
  if (result.error) throw result.error;
  process.exit(result.status ?? 1);
}

console.error("PHP CLI was not found. Set PHP_BINARY or add php to PATH.");
process.exit(1);
