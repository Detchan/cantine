document.addEventListener("DOMContentLoaded", () => {

    const cal = document.getElementById("calendar");
    const monthYear = document.getElementById("monthYear");
    const prev = document.getElementById("prevMonth");
    const next = document.getElementById("nextMonth");
    const bookingList = document.getElementById("bookingList");
    const banner = document.getElementById("banner");

    let current = new Date();
    // Utilisation de l'array vide initialement. Les données seront chargées via loadReservations().
    let reservations = []; 

    function showBanner(message, type = "error") {
        banner.textContent = message;
        banner.className = "banner " + type + " show";

        setTimeout(() => {
            banner.classList.remove("show");
        }, 3500);
    }

    async function loadReservations() {
        try {
            // Recharger le fichier reservations.json à chaque appel pour obtenir l'état actuel
            // Utilisation d'un paramètre anti-cache (?v=...)
            const res = await fetch("reservations.json?v=" + Date.now());
            // Vérifie si le fichier est vide ou n'existe pas (la réponse serait vide ou 404)
            if (res.ok) {
                reservations = await res.json();
            } else {
                 reservations = [];
            }
        } catch (e) {
            reservations = [];
        }
    }

    function cleanPastReservations() {
        const today = new Date().toISOString().slice(0, 10);
        reservations = reservations.filter(r => r >= today);
    }

    function isBlockedForToday() {
        const now = new Date();
        const cutoff = new Date();
        // Vérifie si nous sommes après 10h25
        cutoff.setHours(10, 25, 0, 0); 
        return now >= cutoff;
    }

    function renderCalendar() {
        cal.innerHTML = "";
        const today = new Date().toISOString().slice(0, 10);
        const year = current.getFullYear();
        const month = current.getMonth();

        monthYear.textContent = current.toLocaleDateString("fr-FR", { month: "long", year: "numeric" });
        monthYear.textContent = monthYear.textContent.charAt(0).toUpperCase() + monthYear.textContent.slice(1);

        const daysInMonth = new Date(year, month + 1, 0).getDate();
        const firstDay = new Date(year, month, 1).getDay(); // 0 = Dimanche, 1 = Lundi, etc.

        // Affichage des noms des jours (Lundi à Dimanche)
        const dayNames = ["Lun", "Mar", "Mer", "Jeu", "Ven", "Sam", "Dim"];
        dayNames.forEach(name => {
            const dayNameElement = document.createElement("div");
            dayNameElement.className = "day-name";
            dayNameElement.textContent = name;
            cal.appendChild(dayNameElement);
        });

        // Décalage pour le premier jour du mois (si le mois ne commence pas un Lundi)
        let startingDay = (firstDay === 0 ? 6 : firstDay - 1);
        for (let i = 0; i < startingDay; i++) {
            cal.appendChild(document.createElement("div"));
        }

        for (let i = 1; i <= daysInMonth; i++) {
            const date = `${year}-${String(month + 1).padStart(2, '0')}-${String(i).padStart(2, '0')}`;
            const dayElement = document.createElement("div");
            dayElement.className = "day";
            dayElement.textContent = i;
            dayElement.dataset.date = date;

            const dateObj = new Date(year, month, i, 12, 0, 0);

            // Désactiver les samedis et dimanches
            if (dateObj.getDay() === 0 || dateObj.getDay() === 6) {
                dayElement.classList.add("disabled");
            } 
            // Désactiver les jours passés
            else if (date < today) {
                dayElement.classList.add("disabled");
            } 
            // Désactiver le jour d'aujourd'hui après 10h25
            else if (date === today && isBlockedForToday()) {
                dayElement.classList.add("disabled");
            }

            // Vérifier la réservation
            if (Array.isArray(reservations) && reservations.includes(date)) {
                dayElement.classList.add("reserved");
            }

            // Gestion de l'interaction (seulement si le jour n'est pas désactivé)
            if (!dayElement.classList.contains("disabled")) {
                dayElement.addEventListener("click", async () => {
                    const action = dayElement.classList.contains("reserved") ? "remove" : "add";
                    
                    const form = new FormData();
                    form.append("date", date);
                    form.append("action", action);
                    
                    const response = await fetch("reservation.php", { method: "POST", body: form });
                    const result = await response.text();

                    if (result === "ok") {
                        if (action === "add") {
                            // Mettre à jour l'array local et l'interface
                            reservations.push(date);
                            dayElement.classList.add("reserved");
                            showBanner("Réservation ajoutée.", "success");
                        } else {
                            // Mettre à jour l'array local et l'interface
                            reservations = reservations.filter(r => r !== date);
                            dayElement.classList.remove("reserved");
                            showBanner("Réservation annulée.", "success");
                        }
                        // Mise à jour de la liste des réservations affichée
                        updateBookingList(); 
                    } else if (result === "too-late") {
                        showBanner("Annulation/Réservation impossible après 10h25 pour aujourd'hui.", "error");
                    } else if (result === "admin-blocked") {
                        showBanner("Accès refusé. Les administrateurs ne peuvent pas faire de réservation.", "error");
                    } else if (result === "save-error") {
                        showBanner("Erreur critique: Impossible de sauvegarder les réservations. Vérifiez les permissions d'écriture sur le fichier 'reservations.json'.", "error");
                    } else {
                        // Cas général pour toute autre erreur (souvent un warning PHP)
                        showBanner(`Erreur inattendue lors de la mise à jour de la réservation. (Réponse: ${result.substring(0, 50)}...)`, "error");
                    }
                });
            }

            cal.appendChild(dayElement);
        }
    }
    
    function updateBookingList() {
        bookingList.innerHTML = "";

        // Si la variable reservations n'est pas un tableau (erreur de chargement), sortir.
        if (!Array.isArray(reservations) || reservations.length === 0) {
            bookingList.innerHTML = "<li>Aucune réservation future.</li>";
            return;
        }

        // Afficher seulement les réservations futures ou d'aujourd'hui
        const today = new Date().toISOString().slice(0, 10);
        
        reservations
            .slice()
            .filter(r => r >= today)
            .sort((a, b) => a.localeCompare(b))
            .forEach(r => {

                const li = document.createElement("li");
                const [yyyy, mm, dd] = r.split("-");
                const dateObj = new Date(yyyy, mm - 1, dd, 12, 0, 0); 
                const options = { weekday: "short", day: "numeric", month: "long" };
                let formatted = dateObj.toLocaleDateString("fr-FR", options);
                formatted = formatted.charAt(0).toUpperCase() + formatted.slice(1);
                li.textContent = formatted;
                bookingList.appendChild(li);
            });
    }
    
    // --- Initialisation et Événements ---

    prev.addEventListener("click", () => {
        current.setMonth(current.getMonth() - 1);
        renderCalendar();
    });

    next.addEventListener("click", () => {
        current.setMonth(current.getMonth() + 1);
        renderCalendar();
    });

    // Chargement initial au démarrage
    loadReservations().then(() => {
        cleanPastReservations();
        renderCalendar();
        updateBookingList(); 
    });

});