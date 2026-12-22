import { execFileSync } from "node:child_process";

export default async function globalSetup() {
  const php = process.env.PHP_BINARY || "php";
  execFileSync(php, ["tests/e2e/setup-users.php"], { stdio: "inherit" });
}
