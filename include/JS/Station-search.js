
document.addEventListener("DOMContentLoaded", () => {

    const form = document.getElementById("journey-form");

    function setupStationSearch(inputId, hiddenId, listId) {
        const input = document.getElementById(inputId);
        const hidden = document.getElementById(hiddenId);
        const list = document.getElementById(listId);

        let timeout;
        let controller;

        function closeSuggestions() {
            list.replaceChildren();
            list.classList.remove("active");
        }

        input.addEventListener("input", () => {
            clearTimeout(timeout);
            controller?.abort();

            hidden.value = "";
            closeSuggestions();

            const query = input.value.trim();

            if (query.length < 2) {
                return;
            }

            timeout = setTimeout(async () => {
                controller = new AbortController();

                try {
                    const url = "./include/api/Station-search.php?q="
                        + encodeURIComponent(query);

                    const response = await fetch(url, {
                        signal: controller.signal
                    });

                    if (!response.ok) {
                        throw new Error("Station search failed");
                    }

                    const stations = await response.json();

                    // Ignore results if the user has typed more.
                    if (input.value.trim() !== query) {
                        return;
                    }

                    closeSuggestions();

                    if (!Array.isArray(stations) || !stations.length) {
                        return;
                    }

                    stations.forEach(station => {
                        const option = document.createElement("button");
                        option.type = "button";
                        option.className = "station-option";
                        option.textContent = station.name;

                        option.addEventListener("click", () => {
                            input.value = station.name;
                            hidden.value = station.id;
                            closeSuggestions();
                        });

                        list.appendChild(option);
                    });

                    list.classList.add("active");

                } catch (error) {
                    if (error.name !== "AbortError") {
                        console.error("TfL search:", error);
                        closeSuggestions();
                    }
                }
            }, 300);
        });

        input.addEventListener("keydown", event => {
            if (event.key === "Escape") {
                closeSuggestions();
            }
        });

        document.addEventListener("click", event => {
            if (!event.target.closest(
                "#" + inputId + ", #" + listId
            )) {
                closeSuggestions();
            }
        });
    }

    setupStationSearch(
        "from",
        "from-id",
        "from-suggestions"
    );

    setupStationSearch(
        "to",
        "to-id",
        "to-suggestions"
    );

    form.addEventListener("submit", event => {
        const fromId = document.getElementById("from-id").value;
        const toId = document.getElementById("to-id").value;

        if (!fromId || !toId) {
            event.preventDefault();
            alert("Please select both stations from the suggestions.");
            return;
        }

        if (fromId === toId) {
            event.preventDefault();
            alert("Departure and destination must be different.");
        }
    });
});
