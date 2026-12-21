const fs = require("node:fs");
const path = require("node:path");

const scriptDir = __dirname;
const mobileDir = path.resolve(scriptDir, "..");
const sourceDir = path.resolve(mobileDir, "..", "rapi-fixed");
const webDir = path.join(mobileDir, "www");
const files = [
  "manifest.webmanifest",
  "rapi-icon.svg",
  "sw.js",
  "supabase-config.js",
  "supabase-client.js",
  "mobile-distribution.js",
  "mobile-install.html",
  "mobile-launch.html"
];

fs.rmSync(webDir, { recursive: true, force: true });
fs.mkdirSync(webDir, { recursive: true });

for (const file of files) {
  fs.copyFileSync(path.join(sourceDir, file), path.join(webDir, file));
}

const distributionPath = path.join(webDir, "mobile-distribution.js");
let distributionConfig = fs.readFileSync(distributionPath, "utf8");
const webUrl = process.env.RAPI_WEB_URL || "https://rapionline.vercel.app/rapi-v28.html";
let parsedWebUrl;
try {
  parsedWebUrl = new URL(webUrl);
} catch (error) {
  if (!(error instanceof TypeError)) throw error;
  throw new Error("RAPI_WEB_URL must be an absolute HTTPS URL.");
}
if (parsedWebUrl.protocol !== "https:") {
  throw new Error("RAPI_WEB_URL must use HTTPS.");
}
distributionConfig = distributionConfig.replace('webUrl: ""', `webUrl: ${JSON.stringify(webUrl)}`);
if (distributionConfig.includes('webUrl: ""')) {
  throw new Error("Could not set the canonical Rapi web URL for the mobile build.");
}
fs.writeFileSync(distributionPath, distributionConfig);

let appHtml = fs.readFileSync(path.join(sourceDir, "rapi-v28.html"), "utf8");
if (!appHtml.includes("./mobile-bridge.js")) {
  appHtml = appHtml.replace(
    "</head>",
    '  <script src="./mobile-bridge.js" defer></script>\n</head>'
  );
}
fs.writeFileSync(path.join(webDir, "index.html"), appHtml);
