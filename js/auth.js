document.querySelectorAll(".toggle-password").forEach((button) => {
    button.addEventListener("click", () => {
        const input = document.getElementById(button.dataset.target);
        const showPassword = input.type === "password";
        input.type = showPassword ? "text" : "password";
        button.textContent = showPassword ? "Hide" : "Show";
    });
});

const registerForm = document.getElementById("registerForm");
if (registerForm) {
    registerForm.addEventListener("submit", (event) => {
        const password = document.getElementById("password").value;
        const confirmPassword = document.getElementById("confirm_password").value;
        const error = document.getElementById("passwordError");

        if (password !== confirmPassword) {
            event.preventDefault();
            if (window.rcAlert) { rcAlert("Password Mismatch", "Passwords do not match. Please try again.", "error", { confirmButtonColor: "#7066e0" }); }
            else { error.textContent = "Passwords do not match. Please try again."; }
        } else {
            error.textContent = "";
        }
    });
}
