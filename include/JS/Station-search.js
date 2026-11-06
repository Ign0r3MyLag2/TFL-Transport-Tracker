
document.addEventListener("DOMContentLoaded", () => {

    function setupStationSearch(inputId, hiddenId, listId) {
        const input = document.getElementById(inputId);
        const hidden = document.getElementById(hiddenId);
        const list = document.getElementById(listId);

        // Check that all required elements exist
        if (!input || !hidden || !list) {
            console.error("Station search elements missing:", {
                inputId,
                hiddenId,
                listId
            });
            return;
        }

        let timeout = null;
        let controller = null;

        function closeSuggestions() {
            list.replaceChildren();
            list.classList.remove("active");
        }

        // Search when the user types
        input.addEventListener("input", () => {
            clearTimeout(timeout);

            if (controller) {
                controller.abort();
                controller = null;
            }

            // Clear previously selected station ID
            hidden.value = "";
            closeSuggestions();

            const query = input.value.trim();

            // Require at least 2 characters
            if (query.length < 2) {
                return;
            }

            // Wait until user stops typing
            timeout = setTimeout(async () => {
                const requestController = new AbortController();
                controller = requestController;

                try {
                    const url = "./include/api/Station-search.php?q="
                        + encodeURIComponent(query);

                    const response = await fetch(url, {
                        signal: requestController.signal
                    });

                    if (!response.ok) {
                        throw new Error(
                            "Station search failed: " + response.status
                        );
                    }

                    const stations = await response.json();

                    // Ignore outdated results
                    if (input.value.trim() !== query) {
                        return;
                    }

                    closeSuggestions();

                    if (!Array.isArray(stations) || stations.length === 0) {
                        return;
                    }

                    // Create station suggestions
                    stations.forEach(station => {
                        if (!station.name || !station.id) {
                            return;
                        }

                        const option = document.createElement("button");

                        option.type = "button";
                        option.className = "station-option";
                        option.textContent = station.name;

                        option.addEventListener("click", () => {
                            input.value = station.name;
                            hidden.value = station.id;

                            clearTimeout(timeout);
                            requestController.abort();

                            closeSuggestions();
                        });

                        list.appendChild(option);
                    });

                    if (list.childElementCount > 0) {
                        list.classList.add("active");
                    }

                } catch (error) {
                    if (error.name !== "AbortError") {
                        console.error("TfL station search:", error);
                        closeSuggestions();
                    }
                } finally {
                    if (controller === requestController) {
                        controller = null;
                    }
                }

            }, 300);
        });

        // Close suggestions using Escape
        input.addEventListener("keydown", event => {
            if (event.key === "Escape") {
                closeSuggestions();
            }
        });

        // Close suggestions when clicking elsewhere
        document.addEventListener("click", event => {
            if (
                !input.contains(event.target) &&
                !list.contains(event.target)
            ) {
                closeSuggestions();
            }
        });
    }

    // From station autocomplete
    setupStationSearch(
        "from",
        "from-id",
        "from-suggestions"
    );

    // To station autocomplete
    setupStationSearch(
        "to",
        "to-id",
        "to-suggestions"
    );

});