document.addEventListener("DOMContentLoaded", () => {
  const alerts = document.querySelectorAll(".auto-dismiss");
  alerts.forEach(a => {
    setTimeout(() => { a.style.display = "none"; }, 6000);
  });
});
