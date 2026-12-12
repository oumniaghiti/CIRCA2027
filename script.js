"use strict";

document.addEventListener("DOMContentLoaded", () => {
  const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  /* 1. Countdown */
  const eventDate = new Date("2027-04-25T09:00:00+01:00").getTime();
  const cd = {
    days: document.querySelector("#days"),
    hours: document.querySelector("#hours"),
    minutes: document.querySelector("#minutes"),
    seconds: document.querySelector("#seconds"),
  };

  function updateCountdown() {
    if (!Object.values(cd).every(Boolean)) return;
    const r = Math.max(0, eventDate - Date.now());
    cd.days.textContent = String(Math.floor(r / 86_400_000)).padStart(3, "0");
    cd.hours.textContent = String(Math.floor((r % 86_400_000) / 3_600_000)).padStart(2, "0");
    cd.minutes.textContent = String(Math.floor((r % 3_600_000) / 60_000)).padStart(2, "0");
    cd.seconds.textContent = String(Math.floor((r % 60_000) / 1_000)).padStart(2, "0");
  }
  updateCountdown();
  setInterval(updateCountdown, 1000);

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
    navigation.querySelectorAll("a").forEach((l) => l.addEventListener("click", closeMenu));
    document.addEventListener("keydown", (e) => { if (e.key === "Escape") closeMenu(); });
    document.addEventListener("click", (e) => {
      if (!navigation.contains(e.target) && !menuToggle.contains(e.target)) closeMenu();
    });
  }

  /* 3. Dialogs */
  const registerModal = document.querySelector("#register-modal");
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
      el.addEventListener("click", (e) => {
        if (preventDefault) e.preventDefault();
        openModal(modal);
      });
    });
  }

  bindOpeners("data-open-register", registerModal);
  bindOpeners("data-open-about", aboutModal, true);
  bindOpeners("data-open-program", programModal, true);
  bindOpeners("data-open-speakers", speakersModal);

  document.querySelectorAll(".modal").forEach((modal) => {
    modal.querySelector(".modal-close")?.addEventListener("click", () => modal.close());

    // Close only when the click lands on the backdrop
    modal.addEventListener("click", (e) => {
      if (e.target !== modal) return;
      const r = modal.getBoundingClientRect();
      const inside =
        e.clientX >= r.left && e.clientX <= r.right &&
        e.clientY >= r.top && e.clientY <= r.bottom;
      if (!inside) modal.close();
    });
  });

  /* 4. Registration form (ONE submit handler, ONE close handler) */
  const registerForm = document.querySelector("#register-form");
  const modalIntro = document.querySelector("#register-modal .modal-intro");
  const registerSuccess = document.querySelector("#register-success");
  const categorySelect = document.querySelector('#register-form select[name="category"]');
  const studentCertificate = document.querySelector("#student-certificate");
  const certificateInput = document.querySelector("#certificate");
  const placesCount = document.querySelector("#places-count");

  let remainingPlaces = Number(
    localStorage.getItem("remainingPlaces") ?? 360
);

function updatePlaces() {
    if (placesCount) {
        placesCount.textContent = remainingPlaces;
    }
}

updatePlaces();

  // Certificate upload only for students
  categorySelect?.addEventListener("change", () => {
    const isStudent = categorySelect.value === "student";
    if (studentCertificate) studentCertificate.hidden = !isStudent;
    if (certificateInput) {
      certificateInput.required = isStudent;
      if (!isStudent) certificateInput.value = "";
    }
  });

  registerForm?.addEventListener("submit", async (event) => {
    event.preventDefault();

    if (!registerForm.reportValidity()) return;

    if (remainingPlaces <= 0) {
        alert("Sorry! All places are reserved.");
        return;
    }

    try {
        const formData = new FormData(registerForm);

        const response = await fetch("registration.php", {
            method: "POST",
            body: formData
        });


        //detect email error reuse
        const result = await response.text();
        //get the element from html have the error emil id we find the place of he msg
 const emailError = document.getElementById("email-error");

emailError.textContent = "";
//remove the show class if the user reregester it will not be fount
emailError.classList.remove("show");
//409:conflict
if (response.status === 409) {
    emailError.textContent = "This email is already registered.";
    emailError.classList.add("show");

    const emailInput = registerForm.querySelector('[name="email"]');
    //find the place of the error in the form
    emailInput.scrollIntoView({
        behavior: "smooth",
        block: "center"
    });
     //we put the I to write inside the email box
    emailInput.focus();

    return;
}

        if (!response.ok || !result.includes("Registration submitted successfully!")) {
            alert("Registration failed: " + result);
            return;
        }

        remainingPlaces--;
        localStorage.setItem("remainingPlaces",remainingPlaces)
        updatePlaces();

        registerForm.hidden = true;
        if (modalIntro) modalIntro.hidden = true;
        if (registerSuccess) registerSuccess.hidden = false;

    } catch (error) {
        alert("Could not connect to the server. Please try again.");
        console.error(error);
    }
});

  registerModal?.addEventListener("close", () => {
    registerForm?.reset();
    if (registerForm) registerForm.hidden = false;
    if (modalIntro) modalIntro.hidden = false;
    if (registerSuccess) registerSuccess.hidden = true;
    if (studentCertificate) studentCertificate.hidden = true;
    if (certificateInput) {
      certificateInput.required = false;
      certificateInput.value = "";
    }
  });

  /* 5. Theme cards */
  const themes = {
    cyber: {
      title: "Cybersecurity",
      description: "Cybersecurity is the practice of protecting systems, networks and data from digital attacks. This theme explores modern security challenges and innovative ways to protect the digital world.",
      topics: ["Network Security", "Ethical Hacking", "Data Protection", "Threat Detection"],
      image: "CS.jpg",
    },
    ai: {
      title: "Intelligent Systems",
      description: "Intelligent systems use artificial intelligence and advanced technologies to analyze data, learn and make smart decisions. This theme explores how AI is transforming our daily lives and industries.",
      topics: ["Machine Learning", "Artificial Intelligence", "Smart Applications", "AI Ethics"],
      image: "AI.jpg",
    },
    robotics: {
      title: "Robotics",
      description: "Robotics combines engineering, programming and intelligent systems to design machines capable of performing tasks. This theme explores automation and the future of robots.",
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
      event.preventDefault();

      themeTitle.textContent = data.title;
      themeDescription.textContent = data.description;
      themeImage.hidden = false;
      themeImage.src = data.image;
      themeImage.alt = data.title;
      themeTopics.replaceChildren(
        ...data.topics.map((t) => Object.assign(document.createElement("li"), { textContent: t }))
      );
      openModal(themeModal);
    });
  });

  /* 6. Scroll progress + sticky header */
  const progressBar = document.createElement("div");
  progressBar.className = "scroll-progress";
  progressBar.setAttribute("aria-hidden", "true");
  document.body.prepend(progressBar);

  const header = document.querySelector(".site-header");

  function updateScrollUI() {
    const scrollable = document.documentElement.scrollHeight - window.innerHeight;
    const progress = scrollable > 0 ? window.scrollY / scrollable : 0;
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
      ".event-detail", ".about > *", ".about-highlights article", ".section-heading",
      ".theme-card", ".spekers-card", ".organizer-card", ".feature-card",
      ".partner-logos > span", ".faq-list details",
    ];

    revealSelectors.forEach((selector) => {
      document.querySelectorAll(selector).forEach((el, i) => {
        el.classList.add("reveal");
        el.style.setProperty("--d", `${(i % 6) * 0.09}s`);
      });
    });

    document.querySelector(".about .conference-scene")?.classList.add("from-left");
    document.querySelector(".about-highlights")?.classList.add("from-right");

    const revealObserver = new IntersectionObserver((entries, observer) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        const el = entry.target;
        el.classList.add("in");
        observer.unobserve(el);
        setTimeout(() => {
          el.classList.remove("reveal", "in", "from-left", "from-right");
          el.style.removeProperty("--d");
        }, 1500);
      });
    }, { threshold: 0.12, rootMargin: "0px 0px -35px 0px" });

    document.querySelectorAll(".reveal").forEach((el) => revealObserver.observe(el));
  }

  /* 8. Countdown  numbermove animation */
  Object.values(cd).forEach((el) => {
    if (!el || !("MutationObserver" in window)) return;
    let prev = el.textContent;
    new MutationObserver(() => {
      if (el.textContent === prev) return;
      prev = el.textContent;
      el.classList.remove(" numbermove");
      void el.offsetWidth;
      el.classList.add(" numbermove");
    }).observe(el, { childList: true, characterData: true, subtree: true });
  });

  /* 9. Scroll-spy navigation */
  const navLinks = [...document.querySelectorAll(".nav-link")];

  if ("IntersectionObserver" in window && navLinks.length) {
    const spy = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        navLinks.forEach((link) =>
          link.classList.toggle("active", link.getAttribute("href") === `#${entry.target.id}`)
        );
      });
    }, { rootMargin: "-45% 0px -50% 0px" });

    navLinks.forEach((link) => {
      const section = document.getElementById(link.getAttribute("href").slice(1));
      if (section) spy.observe(section);
    });
  }

  /* 10. Theme toggle (dark / light) */
  const root = document.documentElement;
  const themeButton = document.querySelector(".theme-toggle");
  const colorScheme = window.matchMedia("(prefers-color-scheme: dark)");

  function getSavedTheme() {
    try { return localStorage.getItem("circa-theme"); } catch { return null; }
  }

  function applyTheme(theme) {
    root.dataset.theme = theme;
    themeButton?.setAttribute("aria-label", theme === "dark" ? "Switch to light mode" : "Switch to dark mode");
  }

  applyTheme(getSavedTheme() || (colorScheme.matches ? "dark" : "light"));

  themeButton?.addEventListener("click", () => {
    const next = root.dataset.theme === "dark" ? "light" : "dark";
    applyTheme(next);
    try { localStorage.setItem("circa-theme", next); } catch { /* storage unavailable */ }
  });

  colorScheme.addEventListener("change", (e) => {
    if (!getSavedTheme()) applyTheme(e.matches ? "dark" : "light");
  });

  /* 11. Program day tabs */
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
    tab.addEventListener("keydown", (e) => {
      if (e.key !== "ArrowRight" && e.key !== "ArrowLeft") return;
      const step = e.key === "ArrowRight" ? 1 : -1;
      const next = dayTabs[(index + step + dayTabs.length) % dayTabs.length];
      selectDay(next);
      next.focus();
    });
  });

  /* 12. Contact dialog + contact form */
  const contactLink = document.getElementById("contactLink");
  const contactDialog = document.getElementById("contactDialog");
  const contactForm = document.getElementById("contact-form");
  const contactSuccess = document.getElementById("contact-success");

  contactLink?.addEventListener("click", (e) => {
    e.preventDefault();
    openModal(contactDialog);
  });

  
contactForm?.addEventListener("submit", async (e) => {
    e.preventDefault();

    if (!contactForm.reportValidity()) return;

    try {
        const response = await fetch("contacts.php", {
            method: "POST",
            body: new FormData(contactForm)
        });

        const result = await response.text();

        if (!response.ok) {
            throw new Error(result);
        }

        if (result.trim() === "Message sent successfully!") {
            contactForm.hidden = true;
            if (contactSuccess) contactSuccess.hidden = false;
        } else {
            alert(result);
        }

    } catch (error) {
        alert(error.message || "Something went wrong. Please try again.");
    }
});


  /* 13. Gallery lightbox */
  const galleryModal = document.querySelector("#gallery-modal");
  const galleryPreview = document.querySelector("#gallery-preview");
  const galleryCaption = document.querySelector("#gallery-caption");
  const galleryImages = Array.from(document.querySelectorAll(".gallery-group:first-child img"));
  let galleryIndex = 0;

  function showGalleryImage(index) {
    if (!galleryImages.length) return;
    galleryIndex = (index + galleryImages.length) % galleryImages.length;
    const img = galleryImages[galleryIndex];
    galleryPreview.src = img.src;
    galleryPreview.alt = img.alt;
    galleryCaption.textContent = img.alt;
  }

  if (galleryModal) {
    galleryImages.forEach((img, i) => {
      img.addEventListener("click", () => {
        showGalleryImage(i);
        galleryModal.showModal();
      });
    });

    document.querySelector(".gallery-close")?.addEventListener("click", () => galleryModal.close());
    document.querySelector(".gallery-prev")?.addEventListener("click", () => showGalleryImage(galleryIndex - 1));
    document.querySelector(".gallery-next")?.addEventListener("click", () => showGalleryImage(galleryIndex + 1));

    galleryModal.addEventListener("click", (e) => {
      if (e.target === galleryModal) galleryModal.close();
    });

    document.addEventListener("keydown", (e) => {
      if (!galleryModal.open) return;
      if (e.key === "ArrowRight") showGalleryImage(galleryIndex + 1);
      if (e.key === "ArrowLeft") showGalleryImage(galleryIndex - 1);
    });
  }
});