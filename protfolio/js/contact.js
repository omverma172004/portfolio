const form = document.querySelector("#contact-form");
const status = document.querySelector("#contact-status");
const button = form.querySelector('button[type="submit"]');
const fields = ["name", "email", "phone", "message"].map(name => form.elements[name]);
form.noValidate = true;
button.disabled = false;
let sending = false;

function setError(field, message) {
  document.getElementById(field.getAttribute("aria-describedby")).textContent = message;
  field.setAttribute("aria-invalid", String(Boolean(message)));
}

function validate(field) {
  const value = field.value.trim();
  let error = "";
  if (!value && field.name !== "phone") error = "Please fill out this field.";
  else if (field.name === "email" && !field.validity.valid) error = "Enter a valid email address.";
  else if (field.name === "message" && value.length < 10) error = "Please write at least 10 characters.";
  else if (field.name === "phone" && value && (!/^\+?[0-9 ()-]+$/.test(value) || value.replace(/\D/g, "").length < 7 || value.replace(/\D/g, "").length > 15)) error = "Phone must contain 7 to 15 digits.";
  setError(field, error);
  return !error;
}

form.addEventListener("submit", async event => {
  event.preventDefault();
  if (sending) return;
  if (!fields.map(validate).every(Boolean)) {
    status.textContent = "";
    fields.find(field => field.getAttribute("aria-invalid") === "true")?.focus();
    return;
  }

  sending = true;
  button.disabled = true;
  form.setAttribute("aria-busy", "true");
  status.textContent = "Sending your message…";
  try {
    const tokenResponse = await fetch("./api/contact_token.php", { credentials: "same-origin", cache: "no-store" });
    const tokenData = await tokenResponse.json();
    if (!tokenResponse.ok || !tokenData.success || !tokenData.csrf_token) {
      throw new Error(tokenData.message || "Unable to start the form. Please try again.");
    }
    const response = await fetch("./api/submit_contact.php", {
      method: "POST",
      credentials: "same-origin",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        name: form.elements.name.value.trim(),
        email: form.elements.email.value.trim(),
        phone: form.elements.phone.value.trim(),
        message: form.elements.message.value.trim(),
        csrf_token: tokenData.csrf_token
      })
    });
    const data = await response.json();
    if (!response.ok || !data.success) {
      if (data.fields && typeof data.fields === "object") {
        fields.forEach(field => {
          if (typeof data.fields[field.name] === "string") setError(field, data.fields[field.name]);
        });
      }
      throw new Error(data.message || "Unable to send your message. Please try again.");
    }
    form.reset();
    fields.forEach(field => field.removeAttribute("aria-invalid"));
    status.textContent = "Thanks! Your message has been sent.";
  } catch (error) {
    status.textContent = error instanceof TypeError ? "Unable to connect. Please try again." : (error.message || "Unable to send your message. Please try again.");
  } finally {
    sending = false;
    button.disabled = false;
    form.removeAttribute("aria-busy");
  }
});

form.addEventListener("input", event => {
  if (fields.includes(event.target) && event.target.hasAttribute("aria-invalid")) validate(event.target);
  status.textContent = "";
});
