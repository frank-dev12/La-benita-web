(() => {
  const sidebar = document.getElementById("adminSidebar");
  const toggle = document.getElementById("btnSidebar");
  if (toggle && sidebar) {
    toggle.addEventListener("click", () => sidebar.classList.toggle("open"));
  }

  const data = window.LABENITA_CHART;
  const canvas = document.getElementById("chartVentas");
  if (canvas && window.Chart && data) {
    new window.Chart(canvas, {
      type: "line",
      data: {
        labels: data.etiquetas,
        datasets: [
          {
            label: "Ventas (S/)",
            data: data.valores,
            borderColor: "#c59d5f",
            backgroundColor: "rgba(197, 157, 95, 0.12)",
            pointBackgroundColor: "#c59d5f",
            pointRadius: 5,
            fill: true,
            tension: 0.35,
          },
        ],
      },
      options: {
        plugins: { legend: { display: false } },
        scales: {
          y: {
            beginAtZero: true,
            ticks: {
              callback: (v) => "S/ " + v,
            },
          },
        },
      },
    });
  }

  document.querySelectorAll(".js-toggle-plato").forEach((input) => {
    input.addEventListener("change", async () => {
      const id = input.getAttribute("data-id");
      const activo = input.checked ? 1 : 0;
      const label = input.closest(".pad")?.querySelector(".js-estado-label");
      const csrf = document.querySelector('meta[name="csrf-token"]')?.content || "";
      const body = new URLSearchParams({ accion: "toggle_plato", id, activo: String(activo), csrf });

      try {
        const res = await fetch("dashboard.php", {
          method: "POST",
          headers: {
            "Content-Type": "application/x-www-form-urlencoded",
            "X-Requested-With": "XMLHttpRequest",
            Accept: "application/json",
          },
          body,
        });
        const json = await res.json();
        if (!json.ok) {
          input.checked = !input.checked;
          return;
        }
        if (label) {
          label.textContent = input.checked ? "Activo" : "Inactivo";
          label.style.color = input.checked ? "#2f9e6b" : "#888";
        }
      } catch (e) {
        input.checked = !input.checked;
      }
    });
  });
})();
