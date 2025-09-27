// BANNER
let index = 0;
let slides = document.querySelectorAll(".slide");

function showSlide(n) {
  slides.forEach((slide) => slide.classList.remove("active"));
  index = (n + slides.length) % slides.length;
  slides[index].classList.add("active");
}

// Chuyển slide tự động mỗi 3 giây
setInterval(() => showSlide(index + 1), 3000);

function changeSlide(n) {
  showSlide(index + n);
}

//sidebar
document.querySelector(".menu-button").addEventListener("click", function () {
  document.querySelector(".nav ul").classList.toggle("active");
});

// HEADER
// menu ẩn
function toggleProfileMenu() {
  var menu = document.getElementById("profile-menu");
  menu.style.display = menu.style.display === "none" ? "block" : "none";
}

// Đóng menu nếu click bên ngoài
document.addEventListener("click", function (event) {
  var menu = document.getElementById("profile-menu");
  var profile = document.querySelector(".user-profile img");
  if (!menu.contains(event.target) && event.target !== profile) {
    menu.style.display = "none";
  }
});

//INDEX
// Thêm hiệu ứng khi scroll
const observerOptions = {
  threshold: 0.1,
  rootMargin: "0px 0px -50px 0px",
};

const observer = new IntersectionObserver((entries) => {
  entries.forEach((entry) => {
    if (entry.isIntersecting) {
      entry.target.style.opacity = "1";
      entry.target.style.transform = "translateY(0)";
    }
  });
}, observerOptions);

// Quan sát tất cả các card
document.querySelectorAll(".highlight-card").forEach((card) => {
  observer.observe(card);
});

// Thêm hiệu ứng hover cho icon
document.querySelectorAll(".card-icon").forEach((icon) => {
  icon.addEventListener("mouseenter", function () {
    this.style.transform = "scale(1.1) rotate(5deg)";
  });

  icon.addEventListener("mouseleave", function () {
    this.style.transform = "scale(1) rotate(0deg)";
  });
});

// Thêm hiệu ứng click cho card vaccine
document.querySelectorAll(".vaccine-card").forEach((card) => {
  card.addEventListener("click", function () {
    const vaccineId = this.getAttribute("data-id");
    const vaccineName = this.querySelector(".vaccine-name").textContent;

    window.location.href = "page/vaccine_detail.php?id=" + vaccineId;
  });
});
// expert card
document.querySelectorAll(".expert-card").forEach((card) => {
  card.addEventListener("click", function () {
    const staffId = this.getAttribute("staff-id");
    const staffName = this.querySelector(".expert-name").textContent;

    window.location.href = "page/staffs_detail.php?id=" + staffId;
  });
});

// Hiệu ứng hover cho card
document.querySelectorAll(".expert-card").forEach((card) => {
  card.addEventListener("mouseenter", function () {
    this.style.transform = "translateY(-10px) scale(1.02)";
  });

  card.addEventListener("mouseleave", function () {
    this.style.transform = "translateY(0) scale(1)";
  });
});

// Hiệu ứng ripple cho button
document.querySelectorAll(".btn").forEach((btn) => {
  btn.addEventListener("click", function (e) {
    // Tạo hiệu ứng ripple
    const ripple = document.createElement("div");
    ripple.style.position = "absolute";
    ripple.style.borderRadius = "50%";
    ripple.style.background = "rgba(255,255,255,0.5)";
    ripple.style.pointerEvents = "none";
    ripple.style.transform = "scale(0)";
    ripple.style.animation = "ripple 0.6s linear";

    const rect = this.getBoundingClientRect();
    const size = Math.max(rect.width, rect.height);
    const x = e.clientX - rect.left - size / 2;
    const y = e.clientY - rect.top - size / 2;

    ripple.style.width = ripple.style.height = size + "px";
    ripple.style.left = x + "px";
    ripple.style.top = y + "px";

    this.style.position = "relative";
    this.style.overflow = "hidden";
    this.appendChild(ripple);

    setTimeout(() => {
      ripple.remove();
    }, 600);
  });
});

// Thêm CSS cho animation
const style = document.createElement("style");
style.textContent = `
                            @keyframes ripple {
                                to {
                                    transform: scale(2);
                                    opacity: 0;
                                }
                            }
                        `;
document.head.appendChild(style);

//Trang đặt lịch tiêm (book_appointment.php)
