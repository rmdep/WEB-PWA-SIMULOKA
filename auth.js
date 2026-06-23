const note = document.getElementById("note");
const page = document.body.dataset.page;

if (page === "login") {
  document.getElementById("login-form").addEventListener("submit", async (e) => {
    e.preventDefault();
    try {
      const result = await window.api("auth/login", {
        method: "POST",
        body: JSON.stringify({
          email: document.getElementById("login-email").value.trim(),
          password: document.getElementById("login-password").value,
        }),
      });
      window.setToken(result.token);
      location.href = "index.html";
    } catch (error) {
      note.textContent = error.message;
    }
  });
}

if (page === "register") {
  document.getElementById("register-form").addEventListener("submit", async (e) => {
    e.preventDefault();
    try {
      await window.api("auth/register", {
        method: "POST",
        body: JSON.stringify({
          name: document.getElementById("register-name").value.trim(),
          email: document.getElementById("register-email").value.trim(),
          password: document.getElementById("register-password").value,
        }),
      });
      location.href = "login.html";
    } catch (error) {
      note.textContent = error.message;
    }
  });
}
