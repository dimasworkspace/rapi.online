import { App } from "@capacitor/app";

declare global {
  interface Window {
    RAPI_MOBILE_DISTRIBUTION?: {
      webUrl?: string;
    };
  }
}

const handledCodes = new Set<string>();
const configuredWebUrl = window.RAPI_MOBILE_DISTRIBUTION?.webUrl ||
  "https://rapionline.vercel.app/rapi-v28.html";
const trustedHost = new URL(configuredWebUrl).hostname;

function dispatchHandoff(url: string): void {
  let parsed: URL;
  try {
    parsed = new URL(url);
  } catch {
    return;
  }

  if (
    parsed.protocol !== "https:" ||
    parsed.hostname !== trustedHost ||
    !["/mobile-install.html", "/mobile-launch.html"].includes(parsed.pathname)
  ) {
    return;
  }

  const code = new URLSearchParams(parsed.hash.slice(1)).get("handoff");
  if (!code || !/^[A-Za-z0-9_-]{43}$/.test(code) || handledCodes.has(code)) {
    return;
  }

  handledCodes.add(code);
  window.dispatchEvent(new CustomEvent("rapi-mobile-auth", { detail: { code } }));
}

App.addListener("appUrlOpen", ({ url }) => dispatchHandoff(url)).catch(() => {
  console.error("Unable to register the Rapi mobile link listener.");
});

App.getLaunchUrl()
  .then((launch) => {
    if (launch?.url) {
      dispatchHandoff(launch.url);
    }
  })
  .catch(() => {
    console.error("Unable to read the Rapi mobile launch link.");
  });
