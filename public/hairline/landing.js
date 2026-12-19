/* Mounts the one Hairline figure on the demo landing, as the skill's bench does, minus its controls.
   With reduced motion it stays the static rest pose already in the page. */
window.hairline = (figure) => {
  const stage = document.querySelector("[data-sendorder]");
  if (!stage || matchMedia("(prefers-reduced-motion: reduce)").matches) return;
  HL.inject(document);
  stage.replaceChildren();
  stage.setAttribute("data-hairline", figure.name);
  const svg = HL.mk("svg", { viewBox: "0 0 400 320", "aria-hidden": "true" }, stage);
  figure.mount({ stage, svg, read: { textContent: "" } }, figure.range[1]);
};
