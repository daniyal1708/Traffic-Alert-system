function showMessage() {
    alert("Traffic Monitoring System Running Successfully!");
}

const typingText = "Smart Traffic Monitoring System";
let index = 0;
const typingEl = document.getElementById("typing");

function typeEffect() {
    if (!typingEl) {
        return;
    }
    if (index < typingText.length) {
        typingEl.innerHTML += typingText.charAt(index);
        index++;
        setTimeout(typeEffect, 100);
    }
}

if (typingEl) {
    typeEffect();
}

const messageBox = document.getElementById("messageBox");
const params = new URLSearchParams(window.location.search);

function showToast(message, type = "success") {
    if (!messageBox) {
        return;
    }
    messageBox.textContent = message;
    messageBox.className = type;
    messageBox.style.display = "block";
    setTimeout(() => {
        messageBox.style.display = "none";
    }, 3000);
}

if (messageBox && params.get("success")) {
    showToast("Alert Saved Successfully!", "success");
}

if (messageBox && params.get("error")) {
    showToast("Error Saving Alert!", "error");
}

if (messageBox && params.get("challansuccess")) {
    showToast("Challan created successfully!", "success");
}

if (messageBox && params.get("challanerror")) {
    showToast("Challan could not be created.", "error");
}

const loginForm = document.getElementById("loginForm");
if (loginForm) {
    loginForm.addEventListener("submit", handleLogin);
}

function handleLogin(event) {
    event.preventDefault();
    const username = document.getElementById("username").value.trim();
    const password = document.getElementById("password").value.trim();

    if (username === "traffic" && password === "secure123") {
        window.location.href = "dashboard.php";
        return;
    }

    showToast("Invalid credentials. Use traffic / secure123", "error");
}

const detectButtons = document.querySelectorAll(".detect-btn");
detectButtons.forEach((button) => {
    button.addEventListener("click", async () => {
        const feedName = button.dataset.feed || "Camera";
        const locationName = button.dataset.location || "Unknown location";
        const eventType = "Speed Violation";
        const alertMessage = `${feedName} triggered a violation at ${locationName}.`;

        const formData = new FormData();
        formData.append('event_type', eventType);
        formData.append('camera_id', feedName);
        formData.append('location_name', locationName);
        formData.append('alert_message', alertMessage);
        formData.append('ajax', '1');

        try {
            const response = await fetch('save_alert.php', {
                method: 'POST',
                body: formData,
            });
            const result = await response.json();
            if (result.success) {
                showToast(`Alert created for ${feedName}`, 'success');
            } else {
                showToast('Unable to create alert', 'error');
            }
        } catch (error) {
            showToast('Unable to create alert', 'error');
        }
    });
});

const challanForm = document.getElementById("challanForm");
if (challanForm) {
    challanForm.addEventListener("submit", () => {
        const vehicleNumber = document.getElementById("vehicleNumber").value.trim();
        if (vehicleNumber) {
            showToast(`Creating challan for ${vehicleNumber}`, "success");
        }
    });
}

const snapshotInput = document.getElementById("snapshot");
if (snapshotInput) {
    snapshotInput.addEventListener("change", (event) => {
        const file = event.target.files[0];
        const previewImage = document.getElementById("previewImage");
        if (!file || !previewImage) {
            return;
        }
        const reader = new FileReader();
        reader.onload = function (e) {
            previewImage.src = e.target.result;
            previewImage.style.display = "block";
        };
        reader.readAsDataURL(file);
    });
}

function logout() {
    window.location.href = "logout.php";
}

// Ensure feed videos autoplay (some browsers require a play() promise)
document.addEventListener('DOMContentLoaded', () => {
    const vids = document.querySelectorAll('video[data-autoplay]');
    vids.forEach(v => {
        v.muted = true;
        v.loop = true;
        // Ensure source is loaded then attempt to play. Some browsers block autoplay; handle promise.
        try { v.load(); } catch (e) {}
        const p = v.play();
        if (p && p.then) {
            p.catch(() => {
                // autoplay prevented; enable controls and attempt again after a short delay
                v.controls = true;
                setTimeout(() => {
                    v.play().catch(() =>{});
                }, 500);
            });
        }
    });

    const viewButtons = document.querySelectorAll('.view-video-btn');
    viewButtons.forEach((button) => {
        button.addEventListener('click', async () => {
            const card = button.closest('.feed-card');
            if (!card) return;
            const video = card.querySelector('video');
            const image = card.querySelector('img.feed-thumb');
            if (video) {
                try {
                    await video.play();
                } catch (e) {
                    // ignore play error, still try full screen
                }
                if (video.requestFullscreen) {
                    video.requestFullscreen();
                } else if (video.webkitRequestFullscreen) {
                    video.webkitRequestFullscreen();
                } else if (video.mozRequestFullScreen) {
                    video.mozRequestFullScreen();
                } else if (video.msRequestFullscreen) {
                    video.msRequestFullscreen();
                }
            } else if (image) {
                if (image.requestFullscreen) {
                    image.requestFullscreen();
                } else if (image.webkitRequestFullscreen) {
                    image.webkitRequestFullscreen();
                } else if (image.mozRequestFullScreen) {
                    image.mozRequestFullScreen();
                } else if (image.msRequestFullscreen) {
                    image.msRequestFullscreen();
                }
            }
        });
    });
});
