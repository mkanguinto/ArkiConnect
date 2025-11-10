// calendar.js - Real-time Event Calendar
document.addEventListener('DOMContentLoaded', () => {
    let currentMonth = new Date().getMonth();
    let currentYear = new Date().getFullYear();
    let calendarEvents = {};
    let allUpcomingEvents = [];

    // Fetch events from database
    async function fetchCalendarEvents(year, month) {
        try {
            const response = await fetch(`event_api.php?action=get_calendar_events&year=${year}&month=${month + 1}`);
            const data = await response.json();
            
            if (data.success) {
                calendarEvents = data.events || {};
                renderCalendar();
            }
        } catch (error) {
            console.error('Error fetching calendar events:', error);
        }
    }

    // Fetch all upcoming events for sidebar
    async function fetchUpcomingEvents() {
        try {
            const response = await fetch(`event_api.php?action=get_events`);
            const data = await response.json();
            
            if (data.success) {
                allUpcomingEvents = data.events || [];
                populateSidebar();
            }
        } catch (error) {
            console.error('Error fetching upcoming events:', error);
        }
    }

    // Populate sidebar with upcoming events
    function populateSidebar() {
        const eventList = document.getElementById('upcoming-events-list');
        
        if (!eventList) return;

        if (allUpcomingEvents.length === 0) {
            eventList.innerHTML = '<p style="color: #999; font-size: 0.85rem;">No upcoming events</p>';
            return;
        }

        eventList.innerHTML = '';

        allUpcomingEvents.forEach(event => {
            const eventCard = document.createElement('div');
            eventCard.className = 'event-card';
            
            const eventDate = new Date(event.date);
            const formattedDate = eventDate.toLocaleDateString('en-US', { 
                month: 'short', 
                day: 'numeric'
            });

            const eventTime = event.event_time ? 
                new Date(`2000-01-01 ${event.event_time}`).toLocaleTimeString('en-US', { 
                    hour: '2-digit', 
                    minute: '2-digit' 
                }) : 'Time TBA';

            eventCard.innerHTML = `
                <h4>${event.title}</h4>
                <p><i class="fas fa-calendar-alt"></i> ${formattedDate}</p>
                <p><i class="fas fa-clock"></i> ${eventTime}</p>
                <p><i class="fas fa-map-marker-alt"></i> ${event.location || 'Location TBA'}</p>
            `;

            eventCard.style.cursor = 'pointer';
            eventCard.addEventListener('click', () => {
                showEventModal(event);
            });

            eventList.appendChild(eventCard);
        });
    }

    // Render the calendar
    function renderCalendar() {
        const calendarGrid = document.getElementById('calendar-grid');
        const monthDisplay = document.getElementById('calendar-month-display');
        
        if (!calendarGrid) return;

        const date = new Date(currentYear, currentMonth, 1);
        const monthName = date.toLocaleString('en-US', { month: 'long', year: 'numeric' });
        
        if (monthDisplay) {
            monthDisplay.textContent = monthName;
        }

        // Clear calendar
        calendarGrid.innerHTML = '';

        // Add day headers
        const dayHeaders = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        dayHeaders.forEach(day => {
            const header = document.createElement('div');
            header.className = 'day-header';
            header.textContent = day;
            calendarGrid.appendChild(header);
        });

        // Get first day of month and total days
        const firstDay = date.getDay();
        const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();

        // Add empty cells for days before month starts
        for (let i = 0; i < firstDay; i++) {
            const emptyCell = document.createElement('div');
            emptyCell.className = 'date-cell empty';
            calendarGrid.appendChild(emptyCell);
        }

        // Get today's date for highlighting
        const today = new Date();
        const isCurrentMonth = today.getMonth() === currentMonth && today.getFullYear() === currentYear;
        const todayDate = today.getDate();

        // Add date cells
        for (let day = 1; day <= daysInMonth; day++) {
            const dateCell = document.createElement('div');
            dateCell.className = 'date-cell';
            
            // Check if this is today
            if (isCurrentMonth && day === todayDate) {
                dateCell.classList.add('today');
            }

            const dateNumber = document.createElement('span');
            dateNumber.className = 'date-number';
            dateNumber.textContent = day;
            dateCell.appendChild(dateNumber);

            // Format date as YYYY-MM-DD
            const formattedDate = `${currentYear}-${String(currentMonth + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;

            // Check if there are events on this date
            if (calendarEvents[formattedDate]) {
                const events = calendarEvents[formattedDate];
                
                events.forEach(event => {
                    const eventName = document.createElement('span');
                    eventName.className = 'event-name';
                    eventName.textContent = event.title;
                    eventName.title = event.title; // Tooltip on hover
                    
                    // Add click event to show modal
                    eventName.addEventListener('click', (e) => {
                        e.stopPropagation();
                        showEventModal(event);
                    });
                    
                    dateCell.appendChild(eventName);
                });
            }

            calendarGrid.appendChild(dateCell);
        }
    }

    // Show event modal with details
    function showEventModal(event) {
        const modal = document.getElementById('event-modal');
        const modalTitle = document.getElementById('modal-event-title');
        const modalDate = document.getElementById('modal-event-date');
        const modalTime = document.getElementById('modal-event-time');
        const modalLocation = document.getElementById('modal-event-location');
        const modalDescription = document.getElementById('modal-event-description');

        if (!modal) return;

        modalTitle.textContent = event.title;
        modalDate.textContent = new Date(event.date).toLocaleDateString('en-US', { 
            weekday: 'long', 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric' 
        });
        
        const eventTime = event.event_time || event.time;
        if (eventTime) {
            modalTime.textContent = new Date(`2000-01-01 ${eventTime}`).toLocaleTimeString('en-US', { 
                hour: '2-digit', 
                minute: '2-digit',
                hour12: true
            });
        } else {
            modalTime.textContent = 'Time TBA';
        }
        
        modalLocation.textContent = event.location || 'Location TBA';
        modalDescription.textContent = event.description || 'No description available.';

        modal.style.display = 'flex';
    }

    // Close modal
    const modal = document.getElementById('event-modal');
    const closeBtn = document.querySelector('.event-modal-close');
    
    if (closeBtn) {
        closeBtn.addEventListener('click', () => {
            modal.style.display = 'none';
        });
    }

    if (modal) {
        window.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.style.display = 'none';
            }
        });
    }

    // Navigation buttons
    const prevBtn = document.getElementById('prev-month-btn');
    const nextBtn = document.getElementById('next-month-btn');

    if (prevBtn) {
        prevBtn.addEventListener('click', () => {
            currentMonth--;
            if (currentMonth < 0) {
                currentMonth = 11;
                currentYear--;
            }
            fetchCalendarEvents(currentYear, currentMonth);
        });
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', () => {
            currentMonth++;
            if (currentMonth > 11) {
                currentMonth = 0;
                currentYear++;
            }
            fetchCalendarEvents(currentYear, currentMonth);
        });
    }

    // Initial load
    fetchCalendarEvents(currentYear, currentMonth);
    fetchUpcomingEvents();

    // Auto-refresh every 30 seconds for real-time updates
    setInterval(() => {
        fetchCalendarEvents(currentYear, currentMonth);
        fetchUpcomingEvents();
    }, 30000);
});