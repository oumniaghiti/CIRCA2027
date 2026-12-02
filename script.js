/* CIRCA 2027 — main JavaScript */

"use strict";

document.addEventListener("DOMContentLoaded", () => {
  const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  /* 1. Countdown */
  const eventDate = new Date("2027-04-25T09:00:00+01:00").getTime();
  const countdownFields = {
    days: document.querySelector("#days"),
    hours: document.querySelector("#hours"),
    minutes: document.querySelector("#minutes"),
    seconds: document.querySelector("#seconds"),
  };

  function updateCountdown() {
    if (!Object.values(countdownFields).every(Boolean)) return;

    const remaining = Math.max(0, eventDate - Date.now());
    const days = Math.floor(remaining / 86_400_000);
    const hours = Math.floor((remaining % 86_400_000) / 3_600_000);
    const minutes = Math.floor((remaining % 3_600_000) / 60_000);
    const seconds = Math.floor((remaining % 60_000) / 1_000);

    countdownFields.days.textContent = String(days).padStart(3, "0");
    countdownFields.hours.textContent = String(hours).padStart(2, "0");
    countdownFields.minutes.textContent = String(minutes).padStart(2, "0");
    countdownFields.seconds.textContent = String(seconds).padStart(2, "0");
  }

  updateCountdown();
  window.setInterval(updateCountdown, 1000);

  /* 2. Mobile navigation */
  const menuToggle = document.querySelector(".menu-toggle");
  const navigation = document.querySelector("#primary-nav");

  function closeMenu() {
    if (!menuToggle || !navigation) return;
    menuToggle.setAttribute("aria-expanded", "false");
    navigation.classList.remove("is-open");
  }

  if (menuToggle && navigation) {
    menuToggle.addEventListener("click", () => {
      const isOpen = menuToggle.getAttribute("aria-expanded") === "true";
      menuToggle.setAttribute("aria-expanded", String(!isOpen));
      navigation.classList.toggle("is-open", !isOpen);
    });

    navigation.querySelectorAll("a").forEach((link) => link.addEventListener("click", closeMenu));

    // Close the menu with Escape or when tapping outside of it.
    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape") closeMenu();
    });
    document.addEventListener("click", (event) => {
      if (!navigation.contains(event.target) && !menuToggle.contains(event.target)) closeMenu();
    });
  }

  /* 3. Dialogs: registration, trailer, about, theme details, program, speakers */
  const registerModal = document.querySelector("#register-modal");
  const trailerModal = document.querySelector("#trailer-modal");
  const aboutModal = document.querySelector("#about-modal");
  const themeModal = document.querySelector("#theme-modal");
  const programModal = document.querySelector("#program-modal");
  const speakersModal = document.querySelector("#speakers-modal");

  function openModal(modal) {
    if (modal && typeof modal.showModal === "function" && !modal.open) {
      closeMenu();
      modal.showModal();
    }
  }

  function bindOpeners(attribute, modal, preventDefault = false) {
    document.querySelectorAll(`[${attribute}]`).forEach((el) => {
      el.addEventListener("click", (event) => {
        if (preventDefault) event.preventDefault();
        openModal(modal);
      });
    });
  }

  bindOpeners("data-open-register", registerModal);
  bindOpeners("data-open-trailer", trailerModal);
  bindOpeners("data-open-about", aboutModal, true);
  bindOpeners("data-open-program", programModal, true);
  bindOpeners("data-open-speakers", speakersModal);

  document.querySelectorAll(".modal").forEach((modal) => {
    modal.querySelector(".modal-close")?.addEventListener("click", () => modal.close());

    // Close only when the click lands on the backdrop (outside the dialog box),
    // not on the dialog's own padding.
    modal.addEventListener("click", (event) => {
      if (event.target !== modal) return;
      const r = modal.getBoundingClientRect();
      const inside =
        event.clientX >= r.left && event.clientX <= r.right &&
        event.clientY >= r.top && event.clientY <= r.bottom;
      if (!inside) modal.close();
    });

    modal.querySelectorAll("[data-close-modal]").forEach((el) =>
      el.addEventListener("click", () => modal.close())
    );
  });

  /* 4. Demo registration form */
  const registerForm = document.querySelector("#register-form");
  const modalIntro = document.querySelector("#register-modal .modal-intro");
  const registerSuccess = document.querySelector("#register-success");

  registerForm?.addEventListener("submit", (event) => {
    event.preventDefault();
    if (!registerForm.reportValidity()) return;

    registerForm.hidden = true;
    if (modalIntro) modalIntro.hidden = true;
    if (registerSuccess) registerSuccess.hidden = false;
  });

  registerModal?.addEventListener("close", () => {
    registerForm?.reset();
    if (registerForm) registerForm.hidden = false;
    if (modalIntro) modalIntro.hidden = false;
    if (registerSuccess) registerSuccess.hidden = true;
  });

  /* 5. Theme cards open the theme details dialog */
  const themes = {
    cyber: {
      title: "Cybersecurity",
      description:
        "Cybersecurity is the practice of protecting systems, networks and data from digital attacks. This theme explores modern security challenges and innovative ways to protect the digital world.",
      topics: ["Network Security", "Ethical Hacking", "Data Protection", "Threat Detection"],
      image: "CS.jpg",
    },
    ai: {
      title: "Intelligent Systems",
      description:
        "Intelligent systems use artificial intelligence and advanced technologies to analyze data, learn and make smart decisions. This theme explores how AI is transforming our daily lives and industries.",
      topics: ["Machine Learning", "Artificial Intelligence", "Smart Applications", "AI Ethics"],
      image: "AI.jpg",
    },
    robotics: {
      title: "Robotics",
      description:
        "Robotics combines engineering, programming and intelligent systems to design machines capable of performing tasks. This theme explores automation and the future of robots.",
      topics: ["Robot Design", "Automation", "Human-Robot Interaction", "Industrial Robotics"],
      image: "RB.jpg",
    },
  };

  const themeImage = document.querySelector("#theme-img");
  const themeTitle = document.querySelector("#theme-title");
  const themeDescription = document.querySelector("#theme-description");
  const themeTopics = document.querySelector("#theme-topics");

  themeImage?.addEventListener("error", () => { themeImage.hidden = true; });

  document.querySelectorAll(".theme-card[data-theme]").forEach((card) => {
    card.addEventListener("click", (event) => {
      const data = themes[card.dataset.theme];
      if (!data || !themeModal) return;

      event.preventDefault(); // the inner "Explore" link opens the dialog instead of jumping

      themeTitle.textContent = data.title;
      themeDescription.textContent = data.description;
      themeImage.hidden = false;
      themeImage.src = data.image;
      themeImage.alt = data.title;
      themeTopics.replaceChildren(
        ...data.topics.map((topic) => Object.assign(document.createElement("li"), { textContent: topic }))
      );

      openModal(themeModal);
    });
  });

  /* 6. Scroll progress and sticky-header state */
  const progressBar = document.createElement("div");
  progressBar.className = "scroll-progress";
  progressBar.setAttribute("aria-hidden", "true");
  document.body.prepend(progressBar);

  const header = document.querySelector(".site-header");

  function updateScrollUI() {
    const scrollableHeight = document.documentElement.scrollHeight - window.innerHeight;
    const progress = scrollableHeight > 0 ? window.scrollY / scrollableHeight : 0;

    progressBar.style.transform = `scaleX(${progress})`;
    header?.classList.toggle("is-scrolled", window.scrollY > 20);
  }

  window.addEventListener("scroll", updateScrollUI, { passive: true });
  window.addEventListener("resize", updateScrollUI, { passive: true });
  updateScrollUI();

  /* 7. Scroll reveal */
  if (!reduceMotion && "IntersectionObserver" in window) {
    document.documentElement.classList.add("js-anim");

    const revealSelectors = [
      ".event-detail",
      ".about > *",
      ".about-highlights article",
      ".section-heading",
      ".theme-card",
      ".speaker-card",
      ".organizer-card",
      ".feature-card",
      ".partner-logos > span",
      ".faq-list details",
    ];

    revealSelectors.forEach((selector) => {
      document.querySelectorAll(selector).forEach((element, index) => {
        element.classList.add("reveal");
        element.style.setProperty("--d", `${(index % 6) * 0.09}s`);
      });
    });

    document.querySelector(".about .conference-scene")?.classList.add("from-left");
    document.querySelector(".about-highlights")?.classList.add("from-right");

    const revealObserver = new IntersectionObserver(
      (entries, observer) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) return;

          const element = entry.target;
          element.classList.add("in");
          observer.unobserve(element);

          // After the entrance finishes, drop the reveal classes so hover effects work normally.
          window.setTimeout(() => {
            element.classList.remove("reveal", "in", "from-left", "from-right");
            element.style.removeProperty("--d");
          }, 1500);
        });
      },
      { threshold: 0.12, rootMargin: "0px 0px -35px 0px" }
    );

    document.querySelectorAll(".reveal").forEach((element) => revealObserver.observe(element));
  }

  /* 8. Hero parallax */
  const hero = document.querySelector(".hero-art");

  if (hero && !reduceMotion && window.matchMedia("(hover: hover) and (pointer: fine)").matches) {
    const layers = [
      [hero.querySelector(".planet"), 12],
      [hero.querySelector(".robot"), -16],
      [hero.querySelector(".orbit-one"), 6],
      [hero.querySelector(".orbit-two"), -6],
    ].filter(([element]) => element);

    hero.addEventListener("mousemove", (event) => {
      const rect = hero.getBoundingClientRect();
      const x = (event.clientX - rect.left) / rect.width - 0.5;
      const y = (event.clientY - rect.top) / rect.height - 0.5;

      layers.forEach(([element, strength]) => {
        element.style.setProperty("--px", `${x * strength}px`);
        element.style.setProperty("--py", `${y * strength}px`);
      });
    });

    hero.addEventListener("mouseleave", () => {
      layers.forEach(([element]) => {
        element.style.setProperty("--px", "0px");
        element.style.setProperty("--py", "0px");
      });
    });
  }

  /* 9. Countdown number animation */
  Object.values(countdownFields).forEach((element) => {
    if (!element || !("MutationObserver" in window)) return;

    let previousValue = element.textContent;

    new MutationObserver(() => {
      if (element.textContent === previousValue) return;

      previousValue = element.textContent;
      element.classList.remove("tick");
      void element.offsetWidth;
      element.classList.add("tick");
    }).observe(element, { childList: true, characterData: true, subtree: true });
  });

  /* 10. Scroll-spy navigation */
  const navLinks = [...document.querySelectorAll(".nav-link")];

  if ("IntersectionObserver" in window && navLinks.length) {
    const sectionObserver = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) return;

          navLinks.forEach((link) => {
            link.classList.toggle("active", link.getAttribute("href") === `#${entry.target.id}`);
          });
        });
      },
      { rootMargin: "-45% 0px -50% 0px" }
    );

    navLinks.forEach((link) => {
      const section = document.getElementById(link.getAttribute("href").slice(1));
      if (section) sectionObserver.observe(section);
    });
  }

  /* 11. Theme toggle — follows system until the visitor chooses.
     (The initial theme is applied by a tiny script in <head> to avoid a flash.) */
  const root = document.documentElement;
  const themeButton = document.querySelector(".theme-toggle");
  const colorScheme = window.matchMedia("(prefers-color-scheme: dark)");

  function getSavedTheme() {
    try {
      return window.localStorage.getItem("circa-theme");
    } catch {
      return null;
    }
  }

  function applyTheme(theme) {
    root.dataset.theme = theme;
    themeButton?.setAttribute(
      "aria-label",
      theme === "dark" ? "Switch to light mode" : "Switch to dark mode"
    );
  }

  applyTheme(getSavedTheme() || (colorScheme.matches ? "dark" : "light"));

  themeButton?.addEventListener("click", () => {
    const nextTheme = root.dataset.theme === "dark" ? "light" : "dark";
    applyTheme(nextTheme);

    try {
      window.localStorage.setItem("circa-theme", nextTheme);
    } catch {
      // The theme still works for this page even if storage is unavailable.
    }
  });

  colorScheme.addEventListener("change", (event) => {
    if (!getSavedTheme()) applyTheme(event.matches ? "dark" : "light");
  });

  /* 12. Program dialog day tabs */
  const dayTabs = [...document.querySelectorAll(".day-tab")];
  const dayPanels = document.querySelectorAll(".day-panel");

  function selectDay(tab) {
    dayTabs.forEach((t) => {
      const active = t === tab;
      t.classList.toggle("active", active);
      t.setAttribute("aria-selected", String(active));
      t.tabIndex = active ? 0 : -1;
    });
    dayPanels.forEach((panel) => {
      const show = panel.dataset.panel === tab.dataset.day;
      panel.hidden = !show;
      panel.classList.toggle("active", show);
    });
  }

  dayTabs.forEach((tab, index) => {
    tab.tabIndex = tab.classList.contains("active") ? 0 : -1;
    tab.addEventListener("click", () => selectDay(tab));

    // Arrow-key navigation between tabs.
    tab.addEventListener("keydown", (event) => {
      if (event.key !== "ArrowRight" && event.key !== "ArrowLeft") return;
      const step = event.key === "ArrowRight" ? 1 : -1;
      const next = dayTabs[(index + step + dayTabs.length) % dayTabs.length];
      selectDay(next);
      next.focus();
    });
  });
});