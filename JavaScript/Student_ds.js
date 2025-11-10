document.addEventListener('DOMContentLoaded', () => {
    const leftSidebar = document.getElementById('left-sidebar');
    const rightSidebar = document.getElementById('right-sidebar');
    const collapseToggle = document.getElementById('collapse-toggle');
    const menuToggleLeft = document.getElementById('menu-toggle-left');
    const menuToggleRight = document.getElementById('menu-toggle-right');
    const overlay = document.getElementById('mobile-overlay');

    // Store loaded data to prevent duplicates
    let loadedNotifications = new Set();
    let currentCalendarMonth = currentMonth;
    let currentCalendarYear = currentYear;

    // ===== SIDEBAR TOGGLE =====
    if (collapseToggle) {
        collapseToggle.addEventListener('click', () => {
            leftSidebar.classList.toggle('collapsed');
        });
    }

    if (menuToggleLeft && leftSidebar && overlay) {
        menuToggleLeft.addEventListener('click', () => {
            leftSidebar.classList.add('active');
            rightSidebar.classList.remove('active'); 
            overlay.classList.add('active');
        });
    }

    if (menuToggleRight && rightSidebar && overlay) {
        menuToggleRight.addEventListener('click', () => {
            rightSidebar.classList.add('active');
            leftSidebar.classList.remove('active'); 
            overlay.classList.add('active');
        });
    }

    if (overlay) {
        overlay.addEventListener('click', () => {
            leftSidebar.classList.remove('active');
            rightSidebar.classList.remove('active');
            overlay.classList.remove('active');
        });
    }

    // ===== ALERT MESSAGE =====
    window.alertMessage = function(message, title = "Message") {
        let messageBox = document.getElementById('temp-message-box');
        
        if (!messageBox) {
            messageBox = document.createElement('div');
            messageBox.id = 'temp-message-box';
            messageBox.style.cssText = `
                position: fixed; top: 10%; left: 50%; transform: translateX(-50%); 
                background-color: var(--primary-color, #a43825); color: white; padding: 15px 30px; 
                border-radius: var(--border-radius-sm, 8px); z-index: 10000; box-shadow: var(--shadow-md);
                font-weight: 600; cursor: pointer; opacity: 0; transition: opacity 0.3s ease, transform 0.3s ease;
                min-width: 250px; text-align: center;
            `;
            document.body.appendChild(messageBox); 
            messageBox.onclick = () => messageBox.remove();
        } 
        messageBox.textContent = `${title}: ${message}`;
        messageBox.style.opacity = 1;
        messageBox.style.transform = 'translateY(0%) translateX(-50%)';

        setTimeout(() => {
            messageBox.style.opacity = 0;
            messageBox.style.transform = 'translateY(-20px) translateX(-50%)';
            setTimeout(() => {
                if (document.body.contains(messageBox)) {
                    messageBox.remove();
                }
            }, 300);
        }, 3000);
    }

    // ===== ESCAPE HTML =====
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // ===== FORMAT TIME AGO =====
    function formatTimeAgo(timestamp) {
        const date = new Date(timestamp);
        const now = new Date();
        const diffMs = now - date;
        const diffMins = Math.floor(diffMs / 60000);
        const diffHours = Math.floor(diffMs / 3600000);
        const diffDays = Math.floor(diffMs / 86400000);

        if (diffMins < 1) return 'Just now';
        if (diffMins === 1) return '1 minute ago';
        if (diffMins < 60) return `${diffMins} minutes ago`;
        if (diffHours === 1) return '1 hour ago';
        if (diffHours < 24) return `${diffHours} hours ago`;
        if (diffDays === 1) return '1 day ago';
        if (diffDays < 7) return `${diffDays} days ago`;

        return date.toLocaleDateString();
    }

    // ===== LOAD EVENTS FROM DATABASE =====
    async function loadEventsFromDatabase() {
        const studentEventsContainer = document.getElementById('student-event-list');
        if (!studentEventsContainer) return;

        try {
            const response = await fetch('event_api.php?action=get_events');
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
            
            const data = await response.json();

            if (!data.success) {
                console.error('API Error:', data.error);
                return;
            }

            const events = data.events || [];
            studentEventsContainer.innerHTML = '';

            if (events.length === 0) {
                studentEventsContainer.innerHTML = `
                    <div style="text-align: center; color: var(--text-muted); padding: 20px; font-size: var(--font-sm);">
                        <i class="fas fa-calendar-times" style="font-size: 2rem; margin-bottom: 10px; display: block;"></i>
                        No upcoming events currently available.
                    </div>
                `;
                return;
            }

            events.forEach(event => {
                const eventDate = new Date(event.date);
                if (isNaN(eventDate)) return;

                const day = eventDate.getDate();
                const month = eventDate.toLocaleString('en-US', { month: 'short' }).toUpperCase();

                const eventCard = document.createElement('div');
                eventCard.className = 'event-item-card';
                eventCard.setAttribute('data-event-id', event.id);

                const hostLogoPath = `../Images/${event.hostOrg || 'default-org'}.jpg`;

                // Check if user is already registered
                const isRegistered = event.registered === true || event.registered === 1;

                eventCard.innerHTML = `
                    <div class="event-date-box">
                        <div class="month">${month}</div>
                        <div class="day">${day}</div>
                    </div>
                    <div class="event-info">
                        <p style="font-weight: 600; font-size: var(--font-lg); color: var(--text-dark); margin-bottom: 2px; line-height: 1.2;">
                            ${escapeHtml(event.title)}
                        </p>
                        <p style="font-size: var(--font-sm); color: var(--text-muted); margin-bottom: 8px; line-height: 1.3;">
                            ${escapeHtml(event.description || 'No description provided.')}
                        </p>
                        <div style="display: flex; align-items: center; justify-content: space-between;">
                            <span style="font-size: var(--font-xs); color: var(--text-muted); display: flex; align-items: center;">
                                <img class="host-logo" src="${hostLogoPath}" alt="${event.hostOrg} Logo" onerror="this.onerror=null;this.src='../Images/default-org.png';" loading="lazy">
                                Hosted by <span style="font-weight: 500; margin-left: 4px; color: var(--text-dark);">${escapeHtml(event.hostOrg || 'Unknown')}</span>
                            </span>
                            <div style="font-size: var(--font-sm); color: var(--primary-color); font-weight: 500;">
                                <i class="fas fa-users" style="margin-right: 4px;"></i>
                                <span id="registrants-count-${event.id}">${event.registrants || 0}</span> Registrants
                            </div>
                        </div>
                    </div>
                    <div style="flex-shrink: 0; display: flex; align-items: center;">
                        <button class="register-btn" data-event-id="${event.id}" onclick="registerForEventDB(${event.id}, this)" style="
                            background: ${isRegistered ? '#10B981' : 'var(--primary-color)'}; 
                            color: white; border: none; padding: 8px 12px;
                            border-radius: var(--border-radius-sm); font-weight: 600; cursor: pointer;
                            transition: all var(--transition-fast); font-size: var(--font-sm);
                            box-shadow: var(--shadow-sm);
                        " ${isRegistered ? 'disabled' : ''}>
                            <i class="fas ${isRegistered ? 'fa-check' : 'fa-plus'}"></i> ${isRegistered ? 'Registered' : 'Register'}
                        </button>
                    </div>
                `;

                studentEventsContainer.appendChild(eventCard);
            });

        } catch (error) {
            console.error('Error loading events:', error);
        }
    }

    // ===== REGISTER FOR EVENT WITH EMAIL =====
    window.registerForEventDB = async function(eventId, buttonElement) {
        if (buttonElement.disabled) return;
        
        buttonElement.disabled = true;
        const originalHTML = buttonElement.innerHTML;
        buttonElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Registering...';

        try {
            const response = await fetch('event_api.php?action=register', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ event_id: eventId })
            });

            const data = await response.json();

            if (data.success) {
                buttonElement.innerHTML = '<i class="fas fa-check"></i> Registered!';
                buttonElement.style.backgroundColor = '#10B981';
                buttonElement.style.cursor = 'default';
                buttonElement.disabled = true;
                buttonElement.onclick = null;

                const countEl = document.getElementById(`registrants-count-${eventId}`);
                if (countEl) {
                    countEl.textContent = parseInt(countEl.textContent || 0) + 1;
                }

                alertMessage('✅ Registration successful! Check your email for confirmation.', 'Success');

                setTimeout(() => {
                    loadNotificationsFromDatabase();
                    loadRegisteredEventsFromDatabase();
                }, 1000);
            } else {
                buttonElement.disabled = false;
                buttonElement.innerHTML = originalHTML;
                alertMessage(data.error || 'Registration failed', 'Error');
            }
        } catch (error) {
            console.error('Error:', error);
            buttonElement.disabled = false;
            buttonElement.innerHTML = originalHTML;
            alertMessage('Connection error. Please try again.', 'Error');
        }
    }

    // ===== LOAD NOTIFICATIONS FROM DATABASE =====
    async function loadNotificationsFromDatabase() {
        try {
            const response = await fetch('event_api.php?action=get_notifications');
            const data = await response.json();

            if (!data.success) return;

            const notifications = data.notifications || [];
            updateNotificationUI(notifications);
        } catch (error) {
            console.error('Error loading notifications:', error);
        }
    }

    // ===== UPDATE NOTIFICATION UI =====
    function updateNotificationUI(notifications) {
        const notifContainer = document.getElementById('notifications-container');
        if (!notifContainer) return;

        notifContainer.innerHTML = '';

        if (notifications.length === 0) {
            notifContainer.innerHTML = `
                <div style="text-align: center; color: #999; padding: 15px; font-size: 0.9rem;">
                    <i class="fas fa-bell-slash" style="display: block; margin-bottom: 5px;"></i>
                    No notifications yet
                </div>
            `;
            return;
        }

        notifications.forEach(notif => {
            if (loadedNotifications.has(notif.id)) return;
            loadedNotifications.add(notif.id);

            const notifEl = document.createElement('div');
            notifEl.className = 'notification-item';
            notifEl.style.cssText = `
                padding: 14px;
                border-bottom: 1px solid #e5e7eb;
                transition: background-color 0.2s ease;
                cursor: pointer;
            `;

            let iconClass = 'fa-bell';
            let bgColor = '#dbeafe';
            let iconColor = '#1e40af';

            if (notif.notification_type === 'new_event') {
                iconClass = 'fa-calendar-plus';
                bgColor = '#fef3c7';
                iconColor = '#92400e';
            } else if (notif.notification_type === 'registration') {
                iconClass = 'fa-check-circle';
                bgColor = '#dcfce7';
                iconColor = '#15803d';
            } else if (notif.notification_type === 'event_approved') {
                iconClass = 'fa-thumbs-up';
                bgColor = '#dbeafe';
                iconColor = '#1e40af';
            }

            const timeAgo = formatTimeAgo(notif.created_at);

            notifEl.innerHTML = `
                <div style="display: flex; gap: 12px;">
                    <div style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; border-radius: 50%; background: ${bgColor}; color: ${iconColor}; flex-shrink: 0; font-weight: bold;">
                        <i class="fas ${iconClass}"></i>
                    </div>
                    <div style="flex-grow: 1;">
                        <div style="font-weight: 600; color: var(--text-dark); margin-bottom: 4px; font-size: 0.9rem;">
                            ${escapeHtml(notif.message)}
                        </div>
                        <div style="font-size: 0.85rem; color: var(--text-muted);">
                            ${timeAgo}
                        </div>
                    </div>
                </div>
            `;

            notifEl.addEventListener('click', () => markNotificationRead(notif.id));
            notifContainer.appendChild(notifEl);
        });
    }

    // ===== LOAD REGISTERED EVENTS =====
    async function loadRegisteredEventsFromDatabase() {
        const registeredContainer = document.getElementById('registered-events-list');
        if (!registeredContainer) return;

        try {
            const response = await fetch('event_api.php?action=get_registered_events');
            const data = await response.json();

            if (!data.success) return;

            const events = data.events || [];
            registeredContainer.innerHTML = '';

            if (events.length === 0) {
                registeredContainer.innerHTML = `
                    <li style="text-align: center; color: #999; padding: 15px; font-size: 0.9rem;">
                        <i class="fas fa-bookmark"></i> No registered events
                    </li>
                `;
                return;
            }

            events.forEach(event => {
                const eventDate = new Date(event.date);
                const day = eventDate.getDate();
                const month = eventDate.toLocaleString('en-US', { month: 'short' });

                const li = document.createElement('li');
                li.className = 'event-list-item';
                li.innerHTML = `
                    <div class="date-box">${month} ${day}</div>
                    <div class="info">
                        <div class="title">${escapeHtml(event.title)}</div>
                        <div class="org">${escapeHtml(event.organizer || 'Unknown')}</div>
                    </div>
                `;
                registeredContainer.appendChild(li);
            });
        } catch (error) {
            console.error('Error loading registered events:', error);
        }
    }

    // ===== LOAD ATTENDED EVENTS =====
    async function loadAttendedEventsFromDatabase() {
        const attendedContainer = document.getElementById('attended-events-list');
        if (!attendedContainer) return;

        try {
            const response = await fetch('event_api.php?action=get_attended_events');
            const data = await response.json();

            if (!data.success) return;

            const events = data.events || [];
            attendedContainer.innerHTML = '';

            if (events.length === 0) {
                attendedContainer.innerHTML = `
                    <li style="text-align: center; color: #999; padding: 15px; font-size: 0.9rem;">
                        <i class="fas fa-check-circle"></i> No events attended yet
                    </li>
                `;
                return;
            }

            events.forEach(event => {
                const eventDate = new Date(event.date);
                const day = eventDate.getDate();
                const month = eventDate.toLocaleString('en-US', { month: 'short' });

                const li = document.createElement('li');
                li.className = 'event-list-item';
                li.innerHTML = `
                    <div class="date-box">${month} ${day}</div>
                    <div class="info">
                        <div class="title">${escapeHtml(event.title)}</div>
                        <div class="org">${escapeHtml(event.organizer || 'Unknown')}</div>
                        <span class="attended-badge">Attended</span>
                    </div>
                `;
                attendedContainer.appendChild(li);
            });
        } catch (error) {
            console.error('Error loading attended events:', error);
        }
    }

    // ===== MARK NOTIFICATION AS READ =====
    window.markNotificationRead = async function(notificationId) {
        try {
            await fetch('event_api.php?action=mark_notification_read', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ notification_id: notificationId })
            });
        } catch (error) {
            console.error('Error marking notification as read:', error);
        }
    }

    // ===== RENDER CALENDAR WITH REAL EVENTS =====
    function renderCalendar() {
        const calendarGrid = document.querySelector(".calendar-grid");
        const title = document.querySelector(".calendar-card h3");
        const date = new Date(currentCalendarYear, currentCalendarMonth - 1, 1);
        const monthName = date.toLocaleString('en-US', { month: 'long' });
        
        if (title) title.textContent = `${monthName} ${currentCalendarYear} Calendar`;
        if (!calendarGrid) return;

        calendarGrid.innerHTML = '';

        // Add day headers
        const dayHeaders = ['SUN', 'MON', 'TUE', 'WED', 'THU', 'FRI', 'SAT'];
        dayHeaders.forEach(day => {
            const header = document.createElement('div');
            header.className = 'day-header';
            header.style.cssText = 'font-weight: 600; padding: 10px; text-align: center; border-bottom: 1px solid #ddd; font-size: 0.9rem; color: #a43825;';
            header.textContent = day;
            calendarGrid.appendChild(header);
        });

        const firstDay = date.getDay();
        const daysInMonth = new Date(currentCalendarYear, currentCalendarMonth, 0).getDate();

        // Empty cells before month starts
        for (let i = 0; i < firstDay; i++) {
            const emptyCell = document.createElement('div');
            emptyCell.className = 'date-cell empty';
            emptyCell.style.cssText = 'background: #f5f5f5; padding: 10px; border: 1px solid #eee;';
            calendarGrid.appendChild(emptyCell);
        }

        // Get today's date
        const today = new Date();
        const isCurrentMonth = today.getMonth() === (currentCalendarMonth - 1) && today.getFullYear() === currentCalendarYear;
        const todayDate = today.getDate();

        // Date cells
        for (let day = 1; day <= daysInMonth; day++) {
            const dateCell = document.createElement('div');
            dateCell.className = 'date-cell';
            dateCell.style.cssText = 'border: 1px solid #eee; padding: 8px; min-height: 60px; text-align: left; position: relative; cursor: pointer; transition: background 0.2s; background: white;';
            
            // Highlight today
            if (isCurrentMonth && day === todayDate) {
                dateCell.style.cssText += 'background: #fff5ea; border: 2px solid #a43825; font-weight: 600;';
            }

            dateCell.addEventListener('mouseover', () => {
                if (!(isCurrentMonth && day === todayDate)) {
                    dateCell.style.background = '#f9f9f9';
                }
            });

            dateCell.addEventListener('mouseout', () => {
                if (isCurrentMonth && day === todayDate) {
                    dateCell.style.background = '#fff5ea';
                } else {
                    dateCell.style.background = 'white';
                }
            });

            const dateNum = document.createElement('div');
            dateNum.textContent = day;
            dateNum.style.cssText = 'font-weight: 600; font-size: 0.9rem; color: #333; margin-bottom: 4px;';
            dateCell.appendChild(dateNum);

            // Check for events on this date
            const formattedDate = `${currentCalendarYear}-${String(currentCalendarMonth).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
            
            if (eventDates && eventDates[formattedDate]) {
                const eventIndicator = document.createElement('div');
                eventIndicator.textContent = '●';
                eventIndicator.style.cssText = 'color: #a43825; font-size: 1.2rem; position: absolute; top: 4px; right: 6px;';
                eventIndicator.title = eventDates[formattedDate];
                
                const eventName = document.createElement('div');
                eventName.textContent = eventDates[formattedDate];
                eventName.style.cssText = 'font-size: 0.7rem; color: white; background: #a43825; padding: 2px 4px; border-radius: 3px; margin-top: 4px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;';
                eventName.title = eventDates[formattedDate];
                
                dateCell.appendChild(eventIndicator);
                dateCell.appendChild(eventName);

                dateCell.addEventListener('click', () => {
                    alertMessage(`Event: ${eventDates[formattedDate]}`, "Calendar Event");
                });
            }

            calendarGrid.appendChild(dateCell);
        }

        setupCalendarNavigation();
    }

    // ===== CALENDAR NAVIGATION =====
    function setupCalendarNavigation() {
        const buttons = document.querySelectorAll('.calendar-card .card-icon-button');
        
        if (buttons.length >= 2) {
            buttons[0].onclick = () => {
                if (currentCalendarMonth === 1) {
                    currentCalendarMonth = 12;
                    currentCalendarYear--;
                } else {
                    currentCalendarMonth--;
                }
                renderCalendar();
            };
            
            buttons[1].onclick = () => {
                if (currentCalendarMonth === 12) {
                    currentCalendarMonth = 1;
                    currentCalendarYear++;
                } else {
                    currentCalendarMonth++;
                }
                renderCalendar();
            };
        }
    }

    // ===== INITIAL LOAD =====
    console.log('🚀 Initializing Student Dashboard...');
    renderCalendar();
    loadEventsFromDatabase();
    loadNotificationsFromDatabase();
    loadRegisteredEventsFromDatabase();
    loadAttendedEventsFromDatabase();

    // ===== REAL-TIME SYNC =====
    console.log('⏱️ Setting up real-time sync...');
    
    // Refresh events every 20 seconds
    setInterval(() => {
        loadEventsFromDatabase();
    }, 20000);

    // Refresh notifications every 10 seconds
    setInterval(() => {
        loadNotificationsFromDatabase();
    }, 10000);

    // Refresh registered events every 15 seconds
    setInterval(() => {
        loadRegisteredEventsFromDatabase();
    }, 15000);

    // Refresh attended events every 30 seconds
    setInterval(() => {
        loadAttendedEventsFromDatabase();
    }, 30000);
    
    console.log('✅ Student Dashboard ready!');
});