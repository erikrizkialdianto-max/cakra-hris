import { defineConfig } from "@playwright/test";

const baseURL = process.env.PLAYWRIGHT_BASE_URL || "http://127.0.0.1:8000";

export default defineConfig({
  testDir: "./e2e",
  // Satu retry: kegagalan sesaat server CI (mis. ERR_EMPTY_RESPONSE di
  // run 51482645708 attempt 1, lulus di attempt 2) tidak boleh memblokir
  // push. Kegagalan deterministik tetap gagal dua kali.
  retries: 1,
  timeout: 60_000,
  expect: { timeout: 15_000 },
  fullyParallel: false,
  workers: 1,
  reporter: "list",
  globalSetup: "./tests/e2e/global-setup.ts",
  use: {
    baseURL,
    headless: true,
    screenshot: "only-on-failure",
  },
  projects: [{ name: "chromium", use: { browserName: "chromium" } }],
});
