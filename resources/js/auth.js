document.addEventListener("DOMContentLoaded", function () {
    // Menampilkan dan menyembunyikan password
    const toggles = document.querySelectorAll(".auth-password-toggle, #passwordToggle");

    toggles.forEach(function (toggle) {
        const wrapper = toggle.closest(".auth-input-wrapper");
        const input = wrapper
            ? wrapper.querySelector('input[type="password"], input[type="text"]')
            : document.getElementById("password");

        if (!input) {
            return;
        }

        toggle.addEventListener("click", function () {
            const showPassword = input.type === "password";

            input.type = showPassword ? "text" : "password";

            toggle.setAttribute(
                "aria-label",
                showPassword
                    ? "Sembunyikan kata sandi"
                    : "Tampilkan kata sandi",
            );
        });
    });

    // Pilihan Klien dan Admin
    const tabs = document.querySelectorAll(".auth-tab");
    const info = document.getElementById("authInfoText");

    const messages = {
        customer:
            "Akses papan inspirasi, jadwal fitting dekorasi & rincian reservasi pernikahan.",

        staff: "Akses portal internal untuk pengelolaan reservasi, pelanggan, dan operasional Loki Decoration.",
    };

    tabs.forEach(function (tab) {
        tab.addEventListener("click", function () {
            tabs.forEach(function (item) {
                item.classList.remove("active");
                item.setAttribute("aria-pressed", "false");
            });

            tab.classList.add("active");
            tab.setAttribute("aria-pressed", "true");

            info.textContent = messages[tab.dataset.portal];
        });
    });
});
