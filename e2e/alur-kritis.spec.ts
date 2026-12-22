import { expect, test } from "@playwright/test";

/**
 * E2E Fase 4 CakraHR — alur kritis di browser sungguhan:
 * login gagal, login berhasil ke dashboard, halaman absensi mobile
 * (presigned upload), dan halaman approval HR.
 * User uji dibuat globalSetup (tests/e2e/setup-users.php, idempoten).
 */

const EMPLOYEE = { email: "e2e-employee@cakrahr.test", password: "e2e-password-123" };
const HR = { email: "e2e-hr@cakrahr.test", password: "e2e-password-123" };
const MOBILE_UA =
  "Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 Mobile Safari/537.36";

async function login(page: import("@playwright/test").Page, user: { email: string; password: string }) {
  await page.goto("/login");
  await page.fill('input[name="email"]', user.email);
  await page.fill('input[name="password"]', user.password);
  await page.click('button[type="submit"]');
}

test("login dengan kata sandi salah menampilkan error", async ({ page }) => {
  await page.goto("/login");
  await page.fill('input[name="email"]', EMPLOYEE.email);
  await page.fill('input[name="password"]', "salah-semua");
  await page.click('button[type="submit"]');
  await expect(page.locator("text=tidak sesuai")).toBeVisible();
});

test("login karyawan berhasil masuk dashboard", async ({ page }) => {
  await login(page, EMPLOYEE);
  await expect(page).toHaveURL(/\/dashboard/);
});

test("halaman absensi mobile terbuka di HP dan memuat alur presigned", async ({ browser }) => {
  const context = await browser.newContext({ userAgent: MOBILE_UA });
  const page = await context.newPage();
  await login(page, EMPLOYEE);
  await page.goto("/m/absen");
  await expect(page.getByRole("button", { name: /Absen masuk/ })).toBeVisible();
  await expect(page.locator('input[name="photo_path"]')).toHaveCount(2);
  await context.close();
});

test("HR dapat membuka halaman absensi/approval", async ({ page }) => {
  await login(page, HR);
  await page.goto("/attendance");
  await expect(page).toHaveURL(/\/attendance/);
  await expect(page.locator("body")).toContainText(/Absensi|absensi/i);
});
