(() => {
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || "";

  /* ---------- Avisos (toasts) ---------- */
  const zona = document.getElementById("toastZona");
  const mostrarToasts = () =>
    document.querySelectorAll(".admin-toast:not(.show)").forEach((t) => window.bootstrap.Toast.getOrCreateInstance(t).show());
  const aviso = (mensaje, tipo = "success") => {
    if (!zona) return;
    const el = document.createElement("div");
    el.className = `toast admin-toast toast-${tipo}`;
    el.setAttribute("role", "status");
    el.dataset.bsDelay = "3500";
    el.innerHTML = `<div class="d-flex align-items-center">
        <i class="bi ${tipo === "success" ? "bi-check-circle-fill" : "bi-exclamation-triangle-fill"} ms-3"></i>
        <div class="toast-body"></div>
        <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Cerrar"></button>
      </div>`;
    el.querySelector(".toast-body").textContent = mensaje;
    zona.appendChild(el);
    el.addEventListener("hidden.bs.toast", () => el.remove());
    mostrarToasts();
  };
  mostrarToasts();

  /* ---------- Menú lateral en móvil ---------- */
  const sidebar = document.getElementById("adminSidebar");
  const toggle = document.getElementById("btnSidebar");
  const backdrop = document.getElementById("sidebarBackdrop");
  const setSidebar = (abierto) => {
    sidebar?.classList.toggle("open", abierto);
    backdrop?.classList.toggle("show", abierto);
    toggle?.setAttribute("aria-expanded", String(abierto));
  };
  toggle?.addEventListener("click", () => setSidebar(!sidebar.classList.contains("open")));
  backdrop?.addEventListener("click", () => setSidebar(false));
  document.addEventListener("keydown", (e) => e.key === "Escape" && setSidebar(false));

  /* ---------- Gráfico de ventas ---------- */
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
        plugins: {
          legend: { display: false },
          tooltip: { callbacks: { label: (ctx) => ` S/ ${Number(ctx.parsed.y).toFixed(2)}` } },
        },
        scales: { y: { beginAtZero: true, ticks: { callback: (v) => "S/ " + v } } },
      },
    });
  }

  /* ---------- Llamadas a la API ---------- */
  const api = async (params) => {
    const res = await fetch("api.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded",
        "X-Requested-With": "XMLHttpRequest",
        Accept: "application/json",
      },
      body: new URLSearchParams({ ...params, csrf }),
    });
    let json = {};
    try {
      json = await res.json();
    } catch (e) {
      /* respuesta no JSON */
    }
    if (!res.ok || !json.ok) throw new Error(json.mensaje || "No se pudo guardar");
    return json;
  };

  const recalcularStats = () => {
    const filas = document.querySelectorAll("#tablaPlatos tbody tr");
    if (!filas.length) return;
    let act = 0;
    let dest = 0;
    filas.forEach((tr) => {
      if (tr.dataset.activo === "1") act += 1;
      if (tr.dataset.destacado === "1") dest += 1;
    });
    const set = (id, v) => {
      const el = document.getElementById(id);
      if (el) el.textContent = v;
    };
    set("statActivos", act);
    set("statInactivos", filas.length - act);
    set("statDestacados", dest);
  };

  // Interruptores (activo / categoría) y estrella (destacado).
  document.querySelectorAll(".js-toggle").forEach((el) => {
    const esBoton = el.tagName === "BUTTON";
    el.addEventListener(esBoton ? "click" : "change", async () => {
      const accion = el.dataset.accion;
      const nuevo = esBoton ? el.getAttribute("aria-pressed") !== "true" : el.checked;
      const fila = el.closest("tr");
      el.disabled = true;
      try {
        await api({ accion, id: el.dataset.id, valor: nuevo ? "1" : "0" });
        if (esBoton) {
          el.setAttribute("aria-pressed", String(nuevo));
          el.querySelector("i").className = `bi ${nuevo ? "bi-star-fill" : "bi-star"}`;
        }
        if (fila && accion === "toggle_plato") {
          fila.dataset.activo = nuevo ? "1" : "0";
          fila.classList.toggle("is-off", !nuevo);
        }
        if (fila && accion === "toggle_destacado") fila.dataset.destacado = nuevo ? "1" : "0";
        const label = el.closest(".pad")?.querySelector(".js-estado-label");
        if (label) label.textContent = nuevo ? "Activo" : "Inactivo";
        recalcularStats();
        const textos = {
          toggle_plato: nuevo ? "Plato visible en la web" : "Plato oculto de la web",
          toggle_destacado: nuevo ? "Ahora aparece en la portada" : "Quitado de la portada",
          toggle_categoria: nuevo ? "Categoría visible" : "Categoría oculta (y sus platos)",
        };
        aviso(textos[accion] || "Cambios guardados");
      } catch (err) {
        if (!esBoton) el.checked = !el.checked;
        aviso(err.message, "danger");
      } finally {
        el.disabled = false;
      }
    });
  });

  // Estado de pedidos (dashboard).
  document.querySelectorAll(".js-estado-pedido").forEach((sel) => {
    let anterior = sel.value;
    const clases = { completado: "badge-ok", en_preparacion: "badge-warn", pendiente: "badge-muted", cancelado: "badge-off" };
    sel.addEventListener("change", async () => {
      try {
        await api({ accion: "estado_pedido", id: sel.dataset.id, estado: sel.value, valor: "1" });
        sel.className = `estado-select js-estado-pedido ${clases[sel.value] || "badge-muted"}`;
        anterior = sel.value;
        aviso("Estado del pedido actualizado");
      } catch (err) {
        sel.value = anterior;
        aviso(err.message, "danger");
      }
    });
  });

  // Confirmación antes de acciones destructivas.
  document.querySelectorAll("form[data-confirmar]").forEach((f) =>
    f.addEventListener("submit", (e) => {
      if (!window.confirm(f.dataset.confirmar)) e.preventDefault();
    })
  );

  /* ---------- Página de platos: filtros ---------- */
  const tabla = document.getElementById("tablaPlatos");
  if (tabla) {
    const txt = document.getElementById("filtroTexto");
    const cat = document.getElementById("filtroCategoria");
    const est = document.getElementById("filtroEstado");
    const contador = document.getElementById("contadorPlatos");
    const vacio = document.getElementById("sinResultados");
    const norm = (t) => t.normalize("NFD").replace(/[̀-ͯ]/g, "").toLowerCase();

    const filtrar = () => {
      const q = norm(txt.value.trim());
      let n = 0;
      tabla.querySelectorAll("tbody tr").forEach((tr) => {
        const ok =
          (!q || norm(tr.dataset.nombre).includes(q)) &&
          (!cat.value || tr.dataset.cat === cat.value) &&
          (!est.value ||
            (est.value === "activo" && tr.dataset.activo === "1") ||
            (est.value === "inactivo" && tr.dataset.activo === "0") ||
            (est.value === "destacado" && tr.dataset.destacado === "1"));
        tr.hidden = !ok;
        if (ok) n += 1;
      });
      contador.textContent = `${n} ${n === 1 ? "plato" : "platos"}`;
      vacio.hidden = n > 0;
    };
    [txt, cat, est].forEach((el) => el.addEventListener("input", filtrar));
  }

  /* ---------- Página de platos: formulario crear / editar ---------- */
  const modalEl = document.getElementById("modalPlatoForm");
  if (modalEl) {
    const modal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
    const form = document.getElementById("formPlato");
    const titulo = document.getElementById("modalPlatoTitulo");
    const prev = document.getElementById("imgPreview");
    const prevImg = prev.querySelector("img");
    const campo = (n) => form.querySelector(`[name="${n}"]:not([type=hidden])`) || form.querySelector(`[name="${n}"]`);

    const verImagen = () => {
      const url = campo("imagen").value.trim();
      prevImg.hidden = !/^https?:\/\//i.test(url);
      if (!prevImg.hidden) prevImg.src = url;
    };
    prevImg.addEventListener("error", () => (prevImg.hidden = true));
    campo("imagen").addEventListener("input", verImagen);

    const abrir = (p, conErrores = false) => {
      if (!conErrores) document.getElementById("erroresPlato")?.remove();
      form.classList.remove("was-validated");
      const nuevo = !p || !p.id;
      titulo.textContent = nuevo ? "Agregar plato" : `Editar «${p.nombre}»`;
      form.querySelector('input[name="id"]').value = p?.id || 0;
      ["nombre", "descripcion_corta", "descripcion", "ingredientes", "tiempo_preparacion", "precio", "imagen"].forEach((k) => {
        campo(k).value = p?.[k] ?? "";
      });
      if (p?.categoria_id) campo("categoria_id").value = p.categoria_id;
      document.getElementById("fDestacado").checked = !!p?.destacado;
      document.getElementById("fActivo").checked = p ? p.activo !== false : true;
      if (nuevo && !conErrores) campo("tiempo_preparacion").value = "25 minutos";
      verImagen();
      modal.show();
    };

    document.getElementById("btnNuevoPlato")?.addEventListener("click", () => abrir(null));
    document.querySelectorAll(".js-editar").forEach((b) => b.addEventListener("click", () => abrir(JSON.parse(b.dataset.plato))));
    modalEl.addEventListener("shown.bs.modal", () => campo("nombre").focus());

    form.addEventListener("submit", (e) => {
      if (!form.checkValidity()) {
        e.preventDefault();
        form.classList.add("was-validated");
        form.querySelector(":invalid")?.focus();
      }
    });

    if (window.LABENITA_PLATO_ERROR) abrir(window.LABENITA_PLATO_ERROR, true);
    else if (new URLSearchParams(location.search).has("nuevo")) abrir(null);
  }
})();
