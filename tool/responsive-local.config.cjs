const { defineConfig, devices } = require('@playwright/test');
module.exports = defineConfig({testDir:'../tests/Playwright',timeout:30000,workers:1,reporter:'list',use:{...devices['Desktop Chrome'],headless:true}});
