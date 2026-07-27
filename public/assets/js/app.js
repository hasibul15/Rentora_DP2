const base = document.body.dataset.appBase || "";
document
  .querySelectorAll('a[href^="/"], form[action^="/"]')
  .forEach((element) => {
    const attribute = element.tagName === "FORM" ? "action" : "href";
    element.setAttribute(attribute, base + element.getAttribute(attribute));
  });
document.querySelectorAll("[data-filter]").forEach((button) =>
  button.addEventListener("click", () => {
    document
      .querySelectorAll("[data-filter]")
      .forEach((x) => x.classList.remove("active"));
    button.classList.add("active");
    document
      .querySelectorAll("[data-type]")
      .forEach(
        (card) =>
          (card.hidden =
            button.dataset.filter !== "all" &&
            card.dataset.type !== button.dataset.filter),
      );
  }),
);
