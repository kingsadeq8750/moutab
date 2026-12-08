document.addEventListener("DOMContentLoaded", () => {
  const form  = document.querySelector(".search-form");
  const input = document.getElementById("siteSearch");
  if (!form || !input) return;

  form.addEventListener("submit", (e) => {
    e.preventDefault();
    const q = input.value.trim();
    if (!q) return;
    // TODO: اتصال به موتور جستجو
    alert("جستجو برای: " + q);
  });
});