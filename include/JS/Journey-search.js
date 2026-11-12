
document.addEventListener("DOMContentLoaded", () => {

    console.log("Journey-search.js loaded.");

    // Find the journey search form
    const form =
        document.getElementById("journey-search-form") ||
        document.getElementById("journey-form");

    if (!form) {
        console.error("Journey search form not found.");
        return;
    }

    // Find or create results container
    let results = document.getElementById("journey-results");

    if (!results) {
        results = document.createElement("div");
        results.id = "journey-results";
        results.setAttribute("aria-live", "polite");
        form.insertAdjacentElement("afterend", results);
    }

    console.log("Journey search initialised.");

    let controller = null;
    let requestNumber = 0;

    // Display a message in the results area
    function showMessage(message, isError = false) {
        results.replaceChildren();

        const paragraph = document.createElement("p");
        paragraph.className = isError
            ? "journey-error"
            : "journey-message";

        paragraph.textContent = message;
        results.appendChild(paragraph);
    }

    // Convert TfL date/time to readable London time
    function formatTime(value) {
        if (!value) return "Unknown";

        const date = new Date(value);

        if (Number.isNaN(date.getTime())) {
            return "Unknown";
        }

        return date.toLocaleTimeString("en-GB", {
            timeZone: "Europe/London",
            hour: "2-digit",
            minute: "2-digit"
        });
    }

    // Convert journey duration into hours and minutes
    function formatDuration(minutes) {
        const total = Number(minutes);

        if (!Number.isFinite(total)) {
            return "Unknown";
        }

        const hours = Math.floor(total / 60);
        const mins = Math.round(total % 60);

        if (hours === 0) {
            return `${mins} min`;
        }

        return `${hours} hr ${mins} min`;
    }

    // Create a text element safely
    function createText(tag, className, content) {
        const element = document.createElement(tag);

        element.className = className;
        element.textContent = content;

        return element;
    }

    // Display a single journey
    
    function createJourneyCard(journey, index, search) {
        const card = document.createElement("article");
        card.className = "journey-card";

        const heading = createText(
            "h3",
            "journey-title",
            `Journey ${index + 1}`
        );

        const timeContainer = document.createElement("div");
        timeContainer.className = "journey-times";

        const departure = createText(
            "p",
            "journey-departure",
            `Departure: ${formatTime(journey.startDateTime)}`
        );

        const arrival = createText(
            "p",
            "journey-arrival",
            `Arrival: ${formatTime(journey.arrivalDateTime)}`
        );

        const duration = createText(
            "p",
            "journey-duration",
            `Duration: ${formatDuration(journey.duration)}`
        );

        // Fare returned by TfL, if available
        const totalCost = journey.fare?.totalCost;

        const fareText =
            typeof totalCost === "number" && totalCost >= 0
                ? `£${(totalCost / 100).toFixed(2)}`
                : "Unavailable";

        const fare = createText(
            "p",
            "journey-fare",
            `Fare: ${fareText}`
        );

        // Duration and booking button share one column
        const durationColumn = document.createElement("div");
        durationColumn.className = "journey-duration-column";

        const bookButton = document.createElement("button");
        bookButton.type = "button";
        bookButton.className = "journey-book-button";
        bookButton.textContent = "Book Now";

        // Departure column with fare underneath
        const departureColumn = document.createElement("div");
        departureColumn.className = "journey-departure-column";

        departureColumn.append(departure, fare);

        // Duration column with booking button underneath
        durationColumn.append(duration, bookButton);

        // Three columns across the top
        timeContainer.append(
            departureColumn,
            arrival,
            durationColumn
        );

        card.append(heading, timeContainer);

        // Individual journey legs
        if (Array.isArray(journey.legs) && journey.legs.length > 0) {
            const legsContainer = document.createElement("div");
            legsContainer.className = "journey-legs";

            const legsHeading = createText(
                "h4",
                "journey-legs-title",
                "Journey details"
            );

            legsContainer.appendChild(legsHeading);

            journey.legs.forEach((leg, legIndex) => {
                const legElement = document.createElement("div");
                legElement.className = "journey-leg";

                const mode = leg.mode?.name || "Transport";

                const line =
                    leg.routeOptions?.[0]?.name ||
                    leg.instruction?.summary ||
                    mode;

                const from =
                    leg.departurePoint?.commonName ||
                    "Unknown location";

                const to =
                    leg.arrivalPoint?.commonName ||
                    "Unknown location";

                legElement.append(
                    createText(
                        "p",
                        "journey-leg-title",
                        `${legIndex + 1}. ${line}`
                    ),
                    createText(
                        "p",
                        "journey-leg-route",
                        `${from} → ${to}`
                    ),
                    createText(
                        "p",
                        "journey-leg-duration",
                        formatDuration(leg.duration)
                    )
                );

                legsContainer.appendChild(legElement);
            });

            card.appendChild(legsContainer);
        }

        // Handle booking
        bookButton.addEventListener("click", async () => {
            bookButton.disabled = true;
            bookButton.textContent = "Selecting...";

            try {
                const response = await fetch(
                    "./include/API/Book-journey.php",
                    {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/json",
                            "Accept": "application/json"
                        },
                        credentials: "same-origin",
                        body: JSON.stringify({
                            ...search,
                            journey_index: index,
                            departure: journey.startDateTime,
                            arrival: journey.arrivalDateTime
                        })
                    }
                );

                const data = await response.json();

                if (!response.ok || !data.success) {
                    throw new Error(
                        data.message || "Unable to select journey."
                    );
                }

                // Journey successfully saved to PHP session
                window.location.href = "./tickets/checkout.php";

            } catch (error) {
                console.error("Booking error:", error);

                showMessage(
                    error.message || "Unable to select this journey.",
                    true
                );

                bookButton.disabled = false;
                bookButton.textContent = "Book Now";
            }
        });

        return card;
    }

    // Render all journey results
    function displayJourneys(data) {
        results.replaceChildren();

        console.table(
            data.journeys.map((journey, index) => ({
                journey: index + 1,
                farePence: journey.fare?.totalCost ?? null,
                fareDetails: journey.fare?.fares?.length ?? 0
            }))
        );

        const journeys = data.journeys;

        if (!Array.isArray(journeys) || journeys.length === 0) {
            showMessage(
                "No journeys found for the selected date and time."
            );
            return;
        }

        const heading = createText(
            "h2",
            "journey-results-title",
            `${journeys.length} journey option${journeys.length === 1 ? "" : "s"} found`
        );

        results.appendChild(heading);

        const fragment = document.createDocumentFragment();

        journeys.forEach((journey, index) => {
            fragment.appendChild(
                createJourneyCard(journey, index, data.search)
            );
        });

        results.appendChild(fragment);

        console.log(
            "Successfully displayed",
            journeys.length,
            "journeys."
        );
    }

    // Handle journey search submission
    form.addEventListener("submit", async (event) => {
        event.preventDefault();

        console.log("Journey form submitted.");

        // Cancel previous search and invalidate its response
        controller?.abort();
        const currentRequest = ++requestNumber;
        controller = new AbortController();
        const requestController = controller;

        // Read selected station IDs
        const fromId =
            document.getElementById("from-id")?.value ||
            document.getElementById("from_id")?.value ||
            "";

        const toId =
            document.getElementById("to-id")?.value ||
            document.getElementById("to_id")?.value ||
            "";

        // Validate selected stations
        if (!fromId || !toId) {
            showMessage(
                "Please select both stations from the suggestions.",
                true
            );
            return;
        }

        if (fromId === toId) {
            showMessage(
                "Departure and destination must be different.",
                true
            );
            return;
        }

        // Retrieve form data
        const formData = new FormData(form);

        // Ensure TfL station IDs are included
        formData.set("from_id", fromId);
        formData.set("to_id", toId);

        // Support Departure / Arrival time
        const timeType =
            form.querySelector('[name="time_is"]:checked')?.value ||
            form.querySelector('[name="time_is"]')?.value ||
            "departing";

        formData.set("time_is", timeType);

        // Validate date and time
        const date = formData.get("date");
        const time = formData.get("time");

        if (!date || !time) {
            showMessage(
                "Please select a journey date and time.",
                true
            );
            return;
        }

        console.log("Searching TfL journeys:", {
            from: fromId,
            to: toId,
            date,
            time,
            timeIs: timeType
        });

        showMessage("Searching for journeys...");

        try {
            // Submit search to PHP backend
            const response = await fetch(
                "./include/api/Journey-search.php",
                {
                    method: "POST",
                    body: formData,
                    signal: requestController.signal,
                    headers: {
                        "Accept": "application/json"
                    }
                }
            );

            console.log(
                "TfL backend response status:",
                response.status
            );

            const rawResponse = await response.text();

            // Ignore responses from older searches
            if (currentRequest !== requestNumber) {
                return;
            }

            let data;

            try {
                data = JSON.parse(rawResponse);
            } catch (error) {
                console.error(
                    "Invalid backend response:",
                    rawResponse
                );

                throw new Error(
                    "The server returned invalid JSON. Check Journey-search.php."
                );
            }

            console.log("TfL journey response:", data);

            if (!response.ok || !data.success) {
                throw new Error(
                    data.message ||
                    "Unable to retrieve journey information."
                );
            }

            displayJourneys(data);
            window.scrollBy({
                top: scrollPixels,
                left: 0,
                behavior: 'smooth' // Change to 'instant' for no animation
            });

        } catch (error) {
            if (
                error.name === "AbortError" ||
                currentRequest !== requestNumber
            ) {
                return;
            }

            console.error("Journey search failed:", error);

            showMessage(
                error.message ||
                "An unexpected error occurred.",
                true
            );

        } finally {
            if (controller === requestController) {
                controller = null;
            }
        }
    });
});