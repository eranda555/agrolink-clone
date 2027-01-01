const form = document.querySelector("#login-form, #register-form");
const email = form?.elements.email;
const password = form?.elements.password;
const registering = form?.id === "register-form";
const submit = form?.querySelector(".auth-submit");
const alertBox = document.querySelector("#login-error, #register-error");
const card = document.querySelector(".auth-card");
const reduced = matchMedia("(prefers-reduced-motion: reduce)");

for (const eye of document.querySelectorAll(".auth-secret button")) {
  const input = document.getElementById(eye.getAttribute("aria-controls"));
  const label = input.name === "confirm_password" ? "password confirmation" : "password";
  eye.hidden = false;
  eye.addEventListener("click", () => {
    const reveal = input.type === "password";
    input.type = reveal ? "text" : "password";
    eye.setAttribute("aria-pressed", String(reveal));
    eye.setAttribute("aria-label", (reveal ? "Hide " : "Show ") + label);
    input.focus({preventScroll:true});
  });
}

if (form && form.hasAttribute("data-recovery")) {
  const text = submit.querySelector("span").textContent;
  form.addEventListener("submit",event=>{
    if (submit.disabled) return event.preventDefault();
    submit.disabled = true;
    submit.querySelector("span").textContent = "Please wait…";
    form.setAttribute("aria-busy","true");
  });
  window.addEventListener("pageshow",()=>{
    submit.disabled=false;
    submit.querySelector("span").textContent=text;
    form.removeAttribute("aria-busy");
  });
} else if (form) {
  bindAccount();
}

function bindAccount() {
  if (registering) {
    const fields = form.elements;
    function syncRole() {
      const role = fields.role.value;
      for (const group of document.querySelectorAll(".role-fields")) {
        group.hidden = group.id !== role + "-fields";
      }
      for (const input of document.querySelectorAll("#farmer-fields input, #farmer-fields select")) {
        input.required = role === "farmer";
      }
      fields.land_area.disabled = role !== "farmer";
      fields.business.required = role === "buyer" && fields.buyer_type.value === "business";
      fields.business.closest(".auth-field").hidden = !fields.business.required;
    }
    form.addEventListener("change", syncRole);
    window.addEventListener("pageshow", syncRole);
    syncRole();
    form.addEventListener("input", () => {
      fields.confirm_password.setCustomValidity(fields.confirm_password.value === password.value
        ? "" : "Passwords do not match.");
    });
  }

  function shake() {
    if (reduced.matches) return;
    card.classList.remove("invalid");
    // Restart feedback even when a second validation fails immediately.
    void card.offsetWidth;
    card.classList.add("invalid");
  }
  if (!alertBox.hidden) shake();

  form.addEventListener("input", event => {
    event.target.removeAttribute("aria-invalid");
    alertBox.hidden = true;
  });
  form.addEventListener("submit", event => {
    if (submit.disabled) {
      event.preventDefault();
      return;
    }
    const invalid = !email.validity.valid ? email : !password.value ? password : null;
    if (invalid) {
      event.preventDefault();
      invalid.setAttribute("aria-invalid", "true");
      alertBox.hidden = false;
      alertBox.textContent = invalid === email ? "Enter a valid email address." : "Enter your password.";
      invalid.focus();
      shake();
      return;
    }
    submit.disabled = true;
    submit.querySelector("span").textContent = registering ? "Creating account…" : "Signing in…";
    form.setAttribute("aria-busy", "true");
  });
  window.addEventListener("pageshow", () => {
    submit.disabled = false;
    submit.querySelector("span").textContent = registering ? "Create account" : "Log in";
    form.removeAttribute("aria-busy");
  });
}
