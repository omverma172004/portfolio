fetch("./api/get_settings.php")
  .then(response => {
    if (!response.ok) throw new Error("Settings unavailable");
    return response.json();
  })
  .then(result => {
    if (!result.success || !result.data) return;
    document.querySelectorAll("[data-setting]").forEach(element => {
      const key = element.dataset.setting;
      const value = result.data[key];
      if (typeof value !== "string") return;
      if (key === "email") {
        element.textContent = value || "[YOUR EMAIL]";
        if (value) element.href = "mailto:" + encodeURIComponent(value);
        else element.removeAttribute("href");
      } else if (key === "phone" || key === "city") {
        element.textContent = value || (key === "phone" ? "[MY PHONE]" : "[MY CITY]");
      } else {
        if (!value) {
          element.removeAttribute("href");
          element.setAttribute("aria-disabled", "true");
          return;
        }
        try {
          const url = new URL(value);
          if (!["http:", "https:"].includes(url.protocol)) return;
          element.href = url.href;
          element.removeAttribute("aria-disabled");
        } catch {}
      }
    });
  })
  .catch(() => {});
