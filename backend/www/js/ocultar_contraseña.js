document.addEventListener("DOMContentLoaded", () => {
    const toggles = document.querySelectorAll(".toggle-password");

    toggles.forEach(toggle => {
        toggle.addEventListener("click", () => {
            const targetId = toggle.getAttribute("data-target"); 
            const input = document.getElementById(targetId);

            if (input) {
                if (input.type === "password") {
                    input.type = "text";
                    toggle.src = "../assets/img/ojo_cerrado.png"; 
                } else {
                    input.type = "password";
                    toggle.src = "../assets/img/ojo_abierto.png"; 
                }
            }
        });
    });
});
