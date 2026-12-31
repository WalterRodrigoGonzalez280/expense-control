document.addEventListener("DOMContentLoaded", () => {
    const btnColapsar = document.getElementById("botonColapsarLateral");
    const barraLateral = document.getElementById("barraLateral");
    const contenedorContenido = document.getElementById("contenedorContenido");

    if (btnColapsar && barraLateral && contenedorContenido) {
        btnColapsar.addEventListener("click", () => {
            barraLateral.classList.toggle("colapsada");
            contenedorContenido.classList.toggle("expandido");

            const esColapsada = barraLateral.classList.contains("colapsada");
            btnColapsar.innerHTML = esColapsada
                ? '<i data-lucide="chevron-right"></i>'
                : '<i data-lucide="chevron-left"></i>';
            if (typeof window.EC_RefreshIcons === "function") {
                window.EC_RefreshIcons();
            }
        });
    }

    const btnToggleSuperior = document.getElementById("botonToggleSuperior");
    if (btnToggleSuperior && barraLateral) {
        btnToggleSuperior.addEventListener("click", () => {
            barraLateral.classList.toggle("visible-movil");
        });
    }
});
