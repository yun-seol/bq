// Reservation page JavaScript

class DatePicker {
    constructor(container) {
        this.container = container;
        this.currentDate = new Date();
        this.selectedDate = null;
        this.minDate = new Date();
        this.maxDate = new Date();
        this.maxDate.setMonth(this.maxDate.getMonth() + 3);
        this.unavailableDates = this.generateUnavailableDates();
        
        this.init();
    }
    
    init() {
        this.createDatePicker();
        this.addDatePickerStyles();
    }
    
    generateUnavailableDates() {
        const unavailable = [];
        const today = new Date();
        
        // Generate some random unavailable dates for demo
        for (let i = 0; i < 30; i++) {
            const date = new Date(today);
            date.setDate(today.getDate() + Math.floor(Math.random() * 90));
            if (Math.random() < 0.2) { // 20% chance of being unavailable
                unavailable.push(date.toDateString());
            }
        }
        
        // Always make Mondays unavailable (maintenance day)
        for (let i = 0; i < 90; i++) {
            const date = new Date(today);
            date.setDate(today.getDate() + i);
            if (date.getDay() === 1) { // Monday
                unavailable.push(date.toDateString());
            }
        }
        
        return unavailable;
    }
    
    createDatePicker() {
        this.container.innerHTML = `
            <div class="date-picker">
                <div class="date-picker-header">
                    <button class="btn-nav btn-prev" type="button">‹</button>
                    <h3 class="current-month"></h3>
                    <button class="btn-nav btn-next" type="button">›</button>
                </div>
                <div class="calendar-grid">
                    <div class="day-names">
                        <div class="day-name">일</div>
                        <div class="day-name">월</div>
                        <div class="day-name">화</div>
                        <div class="day-name">수</div>
                        <div class="day-name">목</div>
                        <div class="day-name">금</div>
                        <div class="day-name">토</div>
                    </div>
                    <div class="calendar-days"></div>
                </div>
                <div class="calendar-legend">
                    <div class="legend-item">
                        <span class="legend-color available"></span>
                        <span>예약 가능</span>
                    </div>
                    <div class="legend-item">
                        <span class="legend-color unavailable"></span>
                        <span>예약 불가</span>
                    </div>
                    <div class="legend-item">
                        <span class="legend-color selected"></span>
                        <span>선택됨</span>
                    </div>
                </div>
            </div>
        `;
        
        this.attachDatePickerEvents();
        this.renderCalendar();
    }
    
    attachDatePickerEvents() {
        const prevBtn = this.container.querySelector('.btn-prev');
        const nextBtn = this.container.querySelector('.btn-next');
        
        prevBtn.addEventListener('click', () => {
            this.currentDate.setMonth(this.currentDate.getMonth() - 1);
            this.renderCalendar();
        });
        
        nextBtn.addEventListener('click', () => {
            this.currentDate.setMonth(this.currentDate.getMonth() + 1);
            this.renderCalendar();
        });
    }
    
    renderCalendar() {
        const currentMonth = this.container.querySelector('.current-month');
        const calendarDays = this.container.querySelector('.calendar-days');
        
        // Update month header
        currentMonth.textContent = `${this.currentDate.getFullYear()}년 ${this.currentDate.getMonth() + 1}월`;
        
        // Clear previous days
        calendarDays.innerHTML = '';
        
        // Get first day of month and number of days
        const firstDay = new Date(this.currentDate.getFullYear(), this.currentDate.getMonth(), 1);
        const lastDay = new Date(this.currentDate.getFullYear(), this.currentDate.getMonth() + 1, 0);
        const startingDayOfWeek = firstDay.getDay();
        const numberOfDays = lastDay.getDate();
        
        // Add empty cells for previous month
        for (let i = 0; i < startingDayOfWeek; i++) {
            const emptyDay = document.createElement('div');
            emptyDay.className = 'calendar-day empty';
            calendarDays.appendChild(emptyDay);
        }
        
        // Add days of current month
        for (let day = 1; day <= numberOfDays; day++) {
            const dayElement = document.createElement('div');
            dayElement.className = 'calendar-day';
            dayElement.textContent = day;
            
            const currentDayDate = new Date(this.currentDate.getFullYear(), this.currentDate.getMonth(), day);
            
            // Check if day is in the past
            if (currentDayDate < this.minDate) {
                dayElement.classList.add('disabled');
            }
            // Check if day is unavailable
            else if (this.unavailableDates.includes(currentDayDate.toDateString())) {
                dayElement.classList.add('unavailable');
            }
            // Check if day is selected
            else if (this.selectedDate && 
                     currentDayDate.toDateString() === this.selectedDate.toDateString()) {
                dayElement.classList.add('selected');
            }
            // Day is available
            else {
                dayElement.classList.add('available');
                dayElement.addEventListener('click', () => {
                    this.selectDate(currentDayDate, dayElement);
                });
            }
            
            calendarDays.appendChild(dayElement);
        }
    }
    
    selectDate(date, element) {
        // Remove previous selection
        this.container.querySelectorAll('.calendar-day.selected').forEach(day => {
            day.classList.remove('selected');
            day.classList.add('available');
        });
        
        // Select new date
        element.classList.remove('available');
        element.classList.add('selected');
        this.selectedDate = date;
        
        // Trigger custom event
        const event = new CustomEvent('dateSelected', {
            detail: { date: date, element: element }
        });
        this.container.dispatchEvent(event);
    }
    
    getSelectedDate() {
        return this.selectedDate;
    }
    
    addDatePickerStyles() {
        const style = document.createElement('style');
        style.textContent = `
            .date-picker {
                background: white;
                border-radius: 12px;
                padding: 20px;
                box-shadow: 0 2px 12px rgba(0,0,0,0.1);
                max-width: 400px;
                margin: 0 auto;
            }
            
            .date-picker-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 20px;
            }
            
            .date-picker-header h3 {
                margin: 0;
                color: var(--primary-color);
                font-size: 18px;
            }
            
            .btn-nav {
                background: var(--primary-color);
                color: white;
                border: none;
                width: 32px;
                height: 32px;
                border-radius: 50%;
                cursor: pointer;
                font-size: 16px;
                display: flex;
                align-items: center;
                justify-content: center;
                transition: all 0.3s ease;
            }
            
            .btn-nav:hover {
                background: var(--primary-dark);
                transform: scale(1.1);
            }
            
            .calendar-grid {
                margin-bottom: 16px;
            }
            
            .day-names {
                display: grid;
                grid-template-columns: repeat(7, 1fr);
                gap: 4px;
                margin-bottom: 8px;
            }
            
            .day-name {
                text-align: center;
                font-weight: bold;
                color: var(--text-light);
                font-size: 14px;
                padding: 8px 4px;
            }
            
            .calendar-days {
                display: grid;
                grid-template-columns: repeat(7, 1fr);
                gap: 4px;
            }
            
            .calendar-day {
                aspect-ratio: 1;
                display: flex;
                align-items: center;
                justify-content: center;
                border-radius: 6px;
                font-size: 14px;
                font-weight: 500;
                cursor: pointer;
                transition: all 0.2s ease;
                border: 2px solid transparent;
            }
            
            .calendar-day.empty {
                cursor: default;
            }
            
            .calendar-day.disabled {
                color: var(--text-light);
                cursor: not-allowed;
                background: #f5f5f5;
            }
            
            .calendar-day.unavailable {
                background: #ffebee;
                color: #c62828;
                cursor: not-allowed;
                position: relative;
            }
            
            .calendar-day.unavailable::after {
                content: '';
                position: absolute;
                top: 50%;
                left: 10%;
                right: 10%;
                height: 1px;
                background: #c62828;
                transform: translateY(-50%);
            }
            
            .calendar-day.available {
                background: #e8f5e8;
                color: var(--success-color);
                border-color: transparent;
            }
            
            .calendar-day.available:hover {
                background: var(--success-color);
                color: white;
                transform: scale(1.05);
            }
            
            .calendar-day.selected {
                background: var(--primary-color);
                color: white;
                border-color: var(--primary-dark);
                transform: scale(1.05);
            }
            
            .calendar-legend {
                display: flex;
                justify-content: center;
                gap: 20px;
                flex-wrap: wrap;
            }
            
            .legend-item {
                display: flex;
                align-items: center;
                gap: 6px;
                font-size: 12px;
                color: var(--text-light);
            }
            
            .legend-color {
                width: 12px;
                height: 12px;
                border-radius: 2px;
            }
            
            .legend-color.available {
                background: #e8f5e8;
                border: 1px solid var(--success-color);
            }
            
            .legend-color.unavailable {
                background: #ffebee;
                border: 1px solid #c62828;
            }
            
            .legend-color.selected {
                background: var(--primary-color);
            }
            
            @media (max-width: 480px) {
                .date-picker {
                    padding: 16px;
                }
                
                .calendar-legend {
                    gap: 12px;
                }
                
                .legend-item {
                    font-size: 11px;
                }
            }
        `;
        document.head.appendChild(style);
    }
}

class TimeSlotPicker {
    constructor(container) {
        this.container = container;
        this.selectedTime = null;
        this.timeSlots = this.generateTimeSlots();
        
        this.init();
    }
    
    init() {
        this.createTimeSlotPicker();
    }
    
    generateTimeSlots() {
        const slots = [];
        const startHour = 9;
        const endHour = 17;
        const intervalMinutes = 30;
        
        for (let hour = startHour; hour < endHour; hour++) {
            for (let minutes = 0; minutes < 60; minutes += intervalMinutes) {
                const timeString = `${hour.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}`;
                const isAvailable = this.isTimeAvailable(hour, minutes);
                
                slots.push({
                    time: timeString,
                    available: isAvailable,
                    capacity: this.getCapacityForTime(hour, minutes)
                });
            }
        }
        
        return slots;
    }
    
    isTimeAvailable(hour, minutes) {
        // Some business rules for availability
        if (hour < 9 || hour >= 17) return false;
        if (hour === 12 && minutes === 0) return false; // Lunch break
        if (hour === 12 && minutes === 30) return false; // Extended lunch
        
        // Random unavailability for demo
        return Math.random() > 0.3;
    }
    
    getCapacityForTime(hour, minutes) {
        const baseCapacity = 20;
        const variation = Math.floor(Math.random() * 10);
        return Math.max(5, baseCapacity - variation);
    }
    
    createTimeSlotPicker() {
        this.container.innerHTML = `
            <div class="time-picker">
                <h3>시간 선택</h3>
                <div class="time-slots-grid">
                    ${this.timeSlots.map(slot => `
                        <button class="time-slot ${slot.available ? 'available' : 'unavailable'}" 
                                data-time="${slot.time}" 
                                ${!slot.available ? 'disabled' : ''}>
                            <span class="time-text">${slot.time}</span>
                            <span class="capacity-text">${slot.available ? `${slot.capacity}명 가능` : '예약불가'}</span>
                        </button>
                    `).join('')}
                </div>
            </div>
        `;
        
        this.attachTimeSlotEvents();
        this.addTimeSlotStyles();
    }
    
    attachTimeSlotEvents() {
        const timeSlots = this.container.querySelectorAll('.time-slot.available');
        
        timeSlots.forEach(slot => {
            slot.addEventListener('click', () => {
                this.selectTimeSlot(slot);
            });
        });
    }
    
    selectTimeSlot(slot) {
        // Remove previous selection
        this.container.querySelectorAll('.time-slot.selected').forEach(s => {
            s.classList.remove('selected');
        });
        
        // Select new time
        slot.classList.add('selected');
        this.selectedTime = slot.dataset.time;
        
        // Trigger custom event
        const event = new CustomEvent('timeSelected', {
            detail: { time: this.selectedTime, slot: slot }
        });
        this.container.dispatchEvent(event);
    }
    
    getSelectedTime() {
        return this.selectedTime;
    }
    
    addTimeSlotStyles() {
        const existingStyle = document.getElementById('time-slot-styles');
        if (existingStyle) return;
        
        const style = document.createElement('style');
        style.id = 'time-slot-styles';
        style.textContent = `
            .time-picker {
                background: white;
                border-radius: 12px;
                padding: 20px;
                box-shadow: 0 2px 12px rgba(0,0,0,0.1);
                margin: 20px 0;
            }
            
            .time-picker h3 {
                margin: 0 0 16px 0;
                color: var(--primary-color);
                font-size: 18px;
            }
            
            .time-slots-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
                gap: 8px;
            }
            
            .time-slot {
                display: flex;
                flex-direction: column;
                align-items: center;
                padding: 12px 8px;
                border: 2px solid var(--border-color);
                border-radius: 8px;
                background: white;
                cursor: pointer;
                transition: all 0.3s ease;
                text-align: center;
            }
            
            .time-slot.available {
                border-color: var(--success-color);
                background: #f0f9ff;
            }
            
            .time-slot.available:hover {
                background: var(--primary-color);
                color: white;
                transform: translateY(-2px);
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            }
            
            .time-slot.selected {
                background: var(--primary-color);
                color: white;
                border-color: var(--primary-dark);
                transform: translateY(-2px);
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            }
            
            .time-slot.unavailable {
                background: #f5f5f5;
                color: var(--text-light);
                border-color: #ddd;
                cursor: not-allowed;
            }
            
            .time-text {
                font-size: 16px;
                font-weight: bold;
                margin-bottom: 4px;
            }
            
            .capacity-text {
                font-size: 12px;
                opacity: 0.8;
            }
            
            .time-slot.available:hover .capacity-text,
            .time-slot.selected .capacity-text {
                opacity: 1;
            }
            
            @media (max-width: 480px) {
                .time-slots-grid {
                    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
                }
                
                .time-slot {
                    padding: 10px 6px;
                }
                
                .time-text {
                    font-size: 14px;
                }
                
                .capacity-text {
                    font-size: 11px;
                }
            }
        `;
        document.head.appendChild(style);
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // Initialize date and time pickers
    const datePickerContainer = document.querySelector('.date-picker-container') || 
                                document.querySelector('.calendar-container');
    const timePickerContainer = document.querySelector('.time-picker-container') ||
                                document.querySelector('.time-slots-container');
    
    let datePicker = null;
    let timePicker = null;
    
    if (datePickerContainer) {
        datePicker = new DatePicker(datePickerContainer);
        
        datePickerContainer.addEventListener('dateSelected', (e) => {
            // Update time slots when date is selected
            if (timePicker) {
                timePicker.timeSlots = timePicker.generateTimeSlots();
                timePicker.createTimeSlotPicker();
            }
            updateSummary();
        });
    }
    
    if (timePickerContainer) {
        timePicker = new TimeSlotPicker(timePickerContainer);
        
        timePickerContainer.addEventListener('timeSelected', (e) => {
            updateSummary();
        });
    }
    
    // Legacy calendar functionality for backward compatibility
    const calendarDays = document.querySelectorAll('.calendar-day.available');
    const timeSlots = document.querySelectorAll('.time-slot');
    const calendarNavBtns = document.querySelectorAll('.btn-calendar');
    
    let selectedDate = null;
    let selectedTime = null;
    
    // Calendar day selection
    calendarDays.forEach(day => {
        day.addEventListener('click', function() {
            // Remove previous selection
            document.querySelector('.calendar-day.selected')?.classList.remove('selected');
            
            // Select current day
            this.classList.add('selected');
            selectedDate = this.textContent;
            
            // Update summary
            updateSummary();
            
            // Enable time slots
            timeSlots.forEach(slot => slot.classList.remove('unavailable'));
        });
    });
    
    // Time slot selection
    timeSlots.forEach(slot => {
        slot.addEventListener('click', function() {
            if (this.classList.contains('unavailable')) return;
            
            // Remove previous selection
            document.querySelector('.time-slot.selected')?.classList.remove('selected');
            
            // Select current time
            this.classList.add('selected');
            selectedTime = this.textContent;
            
            // Update summary
            updateSummary();
        });
    });
    
    // Calendar navigation
    calendarNavBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const isNext = this.textContent === '›';
            console.log('Calendar navigation:', isNext ? 'next' : 'previous');
            // Here you would implement actual calendar navigation
        });
    });
    
    // Form step navigation
    const steps = document.querySelectorAll('.step-item');
    let currentStep = 0;
    
    function updateSteps() {
        steps.forEach((step, index) => {
            step.classList.remove('active', 'completed');
            if (index < currentStep) {
                step.classList.add('completed');
            } else if (index === currentStep) {
                step.classList.add('active');
            }
        });
    }
    
    // Service checkboxes for group reservation
    const serviceCheckboxes = document.querySelectorAll('input[name="services[]"]');
    serviceCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', updateSummary);
    });
    
    // Participant count for programs
    const participantSelect = document.querySelector('select[name="participant_count"]');
    if (participantSelect) {
        participantSelect.addEventListener('change', updateSummary);
    }
    
    // Enhanced form validation system
    const reservationFormValidator = {
        rules: {
            name: ['required', 'minLength:2'],
            email: ['required', 'email'],
            phone: ['required', 'phone'],
            group_size: ['required', 'number', 'min:1'],
            participant_count: ['required', 'number', 'min:1'],
            visit_date: ['required'],
            visit_time: ['required'],
            special_requests: ['maxLength:500']
        },
        
        validate(form) {
            const errors = [];
            const formData = new FormData(form);
            
            // Check date and time selection
            const selectedDate = datePicker?.getSelectedDate() || selectedDate;
            const selectedTime = timePicker?.getSelectedTime() || selectedTime;
            
            if (!selectedDate) {
                errors.push({ field: 'date', message: '방문 날짜를 선택해주세요.' });
            }
            
            if (!selectedTime) {
                errors.push({ field: 'time', message: '방문 시간을 선택해주세요.' });
            }
            
            // Validate form fields
            Object.entries(this.rules).forEach(([fieldName, rules]) => {
                const field = form.querySelector(`[name="${fieldName}"]`);
                if (!field) return;
                
                const fieldErrors = formValidator.validate(field, rules);
                if (fieldErrors.length > 0) {
                    errors.push({ field: fieldName, message: fieldErrors[0] });
                }
            });
            
            return errors;
        },
        
        showErrors(errors) {
            // Clear previous errors
            document.querySelectorAll('.field-error').forEach(error => error.remove());
            document.querySelectorAll('.error').forEach(field => field.classList.remove('error'));
            
            // Show new errors
            errors.forEach(error => {
                if (error.field === 'date' || error.field === 'time') {
                    utils.showToast(error.message, 'error');
                } else {
                    const field = document.querySelector(`[name="${error.field}"]`);
                    if (field) {
                        formValidator.showError(field, [error.message]);
                    }
                }
            });
        }
    };
    
    // Booking system with conflict checking
    const bookingSystem = {
        bookings: new Map(), // In real app, this would come from server
        
        async checkAvailability(date, time, partySize = 1) {
            // Simulate API call
            return new Promise((resolve) => {
                setTimeout(() => {
                    const key = `${date.toDateString()}-${time}`;
                    const existing = this.bookings.get(key) || 0;
                    const capacity = 20; // Max capacity per time slot
                    
                    resolve({
                        available: existing + partySize <= capacity,
                        remaining: capacity - existing,
                        suggested: this.getSuggestedTimes(date, time)
                    });
                }, 500);
            });
        },
        
        getSuggestedTimes(date, currentTime) {
            const times = ['09:00', '09:30', '10:00', '10:30', '11:00', '11:30', 
                          '14:00', '14:30', '15:00', '15:30', '16:00', '16:30'];
            
            return times.filter(time => time !== currentTime).slice(0, 3);
        },
        
        async makeReservation(reservationData) {
            return new Promise((resolve, reject) => {
                setTimeout(() => {
                    const key = `${reservationData.date.toDateString()}-${reservationData.time}`;
                    const existing = this.bookings.get(key) || 0;
                    
                    if (existing + reservationData.partySize <= 20) {
                        this.bookings.set(key, existing + reservationData.partySize);
                        
                        resolve({
                            success: true,
                            confirmationNumber: this.generateConfirmationNumber(),
                            data: reservationData
                        });
                    } else {
                        reject(new Error('해당 시간대가 가득 찼습니다. 다른 시간을 선택해주세요.'));
                    }
                }, 1000);
            });
        },
        
        generateConfirmationNumber() {
            const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
            let result = '';
            for (let i = 0; i < 8; i++) {
                result += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            return result;
        }
    };
    
    // Update summary function
    function updateSummary() {
        const summaryDate = document.querySelector('.summary-item .summary-value');
        const summaryTime = document.querySelectorAll('.summary-item .summary-value')[1];
        
        const currentSelectedDate = datePicker?.getSelectedDate() || selectedDate;
        const currentSelectedTime = timePicker?.getSelectedTime() || selectedTime;
        
        if (summaryDate && currentSelectedDate) {
            summaryDate.textContent = `${currentSelectedDate.getFullYear()}년 ${currentSelectedDate.getMonth() + 1}월 ${currentSelectedDate.getDate()}일`;
        }
        
        if (summaryTime && currentSelectedTime) {
            summaryTime.textContent = currentSelectedTime;
        }
        
        // Calculate total price
        calculateTotal();
        
        // Check availability if both date and time are selected
        if (currentSelectedDate && currentSelectedTime) {
            checkAndShowAvailability(currentSelectedDate, currentSelectedTime);
        }
    }
    
    // Availability checking function
    async function checkAndShowAvailability(date, time) {
        const partySize = parseInt(document.querySelector('input[name="group_size"]')?.value || 
                                 document.querySelector('select[name="participant_count"]')?.value || 1);
        
        try {
            showLoading();
            const availability = await bookingSystem.checkAvailability(date, time, partySize);
            hideLoading();
            
            let availabilityInfo = document.querySelector('.availability-info');
            if (!availabilityInfo) {
                availabilityInfo = document.createElement('div');
                availabilityInfo.className = 'availability-info';
                
                const summaryContainer = document.querySelector('.reservation-summary');
                if (summaryContainer) {
                    summaryContainer.appendChild(availabilityInfo);
                }
            }
            
            if (availability.available) {
                availabilityInfo.innerHTML = `
                    <div class="availability-status available">
                        <span class="status-icon">✓</span>
                        <span class="status-text">예약 가능 (${availability.remaining}자리 남음)</span>
                    </div>
                `;
            } else {
                availabilityInfo.innerHTML = `
                    <div class="availability-status unavailable">
                        <span class="status-icon">✗</span>
                        <span class="status-text">해당 시간은 예약이 불가합니다</span>
                    </div>
                    <div class="suggested-times">
                        <h5>추천 시간:</h5>
                        <div class="suggested-time-slots">
                            ${availability.suggested.map(time => 
                                `<button class="suggested-time-btn" data-time="${time}">${time}</button>`
                            ).join('')}
                        </div>
                    </div>
                `;
                
                // Add event listeners for suggested times
                availabilityInfo.querySelectorAll('.suggested-time-btn').forEach(btn => {
                    btn.addEventListener('click', () => {
                        const time = btn.dataset.time;
                        if (timePicker) {
                            // Update time picker
                            const timeSlot = timePicker.container.querySelector(`[data-time="${time}"]`);
                            if (timeSlot) {
                                timePicker.selectTimeSlot(timeSlot);
                            }
                        }
                        selectedTime = time;
                        updateSummary();
                    });
                });
            }
        } catch (error) {
            hideLoading();
            utils.showToast('예약 가능 여부를 확인할 수 없습니다.', 'error');
        }
    }
    
    // Calculate total price
    function calculateTotal() {
        let total = 0;
        const basePriceElement = document.querySelector('#summary-total');
        
        // Get base price from program or group
        if (document.getElementById('selected-program-price')) {
            const priceText = document.getElementById('selected-program-price').textContent;
            total = parseInt(priceText.replace(/[^\d]/g, ''));
            
            // Multiply by participant count
            const participantCount = document.querySelector('select[name="participant_count"]')?.value || 1;
            total *= parseInt(participantCount);
        } else {
            // Group reservation calculation
            const groupSize = document.querySelector('input[name="group_size"]')?.value || 30;
            total = parseInt(groupSize) * 2400; // Group discount price
            
            // Add services
            serviceCheckboxes.forEach(checkbox => {
                if (checkbox.checked) {
                    switch(checkbox.value) {
                        case 'guide':
                            total += 5000;
                            break;
                        case 'photo':
                            total += 10000;
                            break;
                        case 'activity':
                            total += parseInt(groupSize) * 3000;
                            break;
                        case 'lunch':
                            total += parseInt(groupSize) * 8000;
                            break;
                    }
                }
            });
        }
        
        if (basePriceElement) {
            basePriceElement.textContent = utils.formatPrice(total);
        }
    }
    
    // Enhanced form submission
    const reservationForm = document.querySelector('.reservation-form');
    if (reservationForm) {
        reservationForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            // Validate form
            const errors = reservationFormValidator.validate(this);
            if (errors.length > 0) {
                reservationFormValidator.showErrors(errors);
                return;
            }
            
            // Prepare reservation data
            const formData = new FormData(this);
            const reservationData = {
                date: datePicker?.getSelectedDate() || selectedDate,
                time: timePicker?.getSelectedTime() || selectedTime,
                name: formData.get('name'),
                email: formData.get('email'),
                phone: formData.get('phone'),
                partySize: parseInt(formData.get('group_size') || formData.get('participant_count') || 1),
                specialRequests: formData.get('special_requests') || '',
                services: Array.from(formData.getAll('services[]')),
                timestamp: new Date()
            };
            
            try {
                showLoading();
                const result = await bookingSystem.makeReservation(reservationData);
                hideLoading();
                
                if (result.success) {
                    showConfirmationModal(result);
                }
            } catch (error) {
                hideLoading();
                utils.showToast(error.message, 'error');
            }
        });
    }
    
    // Confirmation modal
    function showConfirmationModal(result) {
        const modal = document.createElement('div');
        modal.className = 'confirmation-modal';
        modal.innerHTML = `
            <div class="modal-content">
                <div class="confirmation-header">
                    <div class="success-icon">✓</div>
                    <h2>예약이 완료되었습니다!</h2>
                </div>
                <div class="confirmation-body">
                    <div class="confirmation-number">
                        <label>예약 번호</label>
                        <span class="number">${result.confirmationNumber}</span>
                    </div>
                    <div class="reservation-details">
                        <div class="detail-item">
                            <label>방문 날짜</label>
                            <span>${result.data.date.getFullYear()}년 ${result.data.date.getMonth() + 1}월 ${result.data.date.getDate()}일</span>
                        </div>
                        <div class="detail-item">
                            <label>방문 시간</label>
                            <span>${result.data.time}</span>
                        </div>
                        <div class="detail-item">
                            <label>예약자</label>
                            <span>${result.data.name}</span>
                        </div>
                        <div class="detail-item">
                            <label>인원수</label>
                            <span>${result.data.partySize}명</span>
                        </div>
                    </div>
                    <div class="confirmation-notes">
                        <h4>예약 안내</h4>
                        <ul>
                            <li>예약 변경은 방문 2일 전까지 가능합니다.</li>
                            <li>취소 시 24시간 전까지 무료 취소가 가능합니다.</li>
                            <li>방문 시 예약 번호를 말씀해 주세요.</li>
                            <li>확인 이메일이 발송되었습니다.</li>
                        </ul>
                    </div>
                </div>
                <div class="confirmation-footer">
                    <button class="btn btn-primary btn-close-modal">확인</button>
                    <button class="btn btn-secondary btn-print">예약확인서 출력</button>
                </div>
            </div>
        `;
        
        modal.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10000;
            opacity: 0;
            transition: opacity 0.3s ease;
        `;
        
        document.body.appendChild(modal);
        
        setTimeout(() => {
            modal.style.opacity = '1';
        }, 10);
        
        // Event listeners
        modal.querySelector('.btn-close-modal').addEventListener('click', () => {
            modal.style.opacity = '0';
            setTimeout(() => {
                if (modal.parentNode) {
                    modal.parentNode.removeChild(modal);
                }
                // Redirect to home or reset form
                window.location.href = '/';
            }, 300);
        });
        
        modal.querySelector('.btn-print').addEventListener('click', () => {
            printReservationDetails(result);
        });
        
        // Send confirmation email (simulate)
        sendConfirmationEmail(result.data);
    }
    
    // Print reservation details
    function printReservationDetails(result) {
        const printWindow = window.open('', '_blank');
        printWindow.document.write(`
            <html>
            <head>
                <title>예약 확인서</title>
                <style>
                    body { font-family: Arial, sans-serif; padding: 20px; }
                    .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 20px; margin-bottom: 20px; }
                    .detail { margin: 10px 0; }
                    .label { font-weight: bold; display: inline-block; width: 120px; }
                    .notes { margin-top: 30px; padding: 20px; background: #f5f5f5; }
                </style>
            </head>
            <body>
                <div class="header">
                    <h1>식물원 예약 확인서</h1>
                    <p>예약번호: ${result.confirmationNumber}</p>
                </div>
                <div class="details">
                    <div class="detail"><span class="label">방문 날짜:</span> ${result.data.date.getFullYear()}년 ${result.data.date.getMonth() + 1}월 ${result.data.date.getDate()}일</div>
                    <div class="detail"><span class="label">방문 시간:</span> ${result.data.time}</div>
                    <div class="detail"><span class="label">예약자:</span> ${result.data.name}</div>
                    <div class="detail"><span class="label">인원수:</span> ${result.data.partySize}명</div>
                    <div class="detail"><span class="label">연락처:</span> ${result.data.phone}</div>
                    <div class="detail"><span class="label">이메일:</span> ${result.data.email}</div>
                </div>
                <div class="notes">
                    <h3>예약 안내사항</h3>
                    <ul>
                        <li>예약 변경은 방문 2일 전까지 가능합니다.</li>
                        <li>취소 시 24시간 전까지 무료 취소가 가능합니다.</li>
                        <li>방문 시 예약 번호를 말씀해 주세요.</li>
                    </ul>
                </div>
            </body>
            </html>
        `);
        printWindow.document.close();
        printWindow.print();
    }
    
    // Send confirmation email (simulate)
    function sendConfirmationEmail(data) {
        // In a real application, this would send an API request
        console.log('Sending confirmation email to:', data.email);
        setTimeout(() => {
            utils.showToast('확인 이메일이 발송되었습니다.', 'success');
        }, 1000);
    }
    
    // Add reservation-specific styles
    const reservationStyles = document.createElement('style');
    reservationStyles.textContent = `
        /* Availability info styles */
        .availability-info {
            margin: 20px 0;
            padding: 16px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            background: white;
        }
        
        .availability-status {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
        }
        
        .availability-status.available {
            color: var(--success-color);
        }
        
        .availability-status.unavailable {
            color: #dc3545;
        }
        
        .status-icon {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            color: white;
        }
        
        .availability-status.available .status-icon {
            background: var(--success-color);
        }
        
        .availability-status.unavailable .status-icon {
            background: #dc3545;
        }
        
        .suggested-times {
            margin-top: 16px;
            padding-top: 16px;
            border-top: 1px solid var(--border-color);
        }
        
        .suggested-times h5 {
            margin: 0 0 8px 0;
            color: var(--text-color);
            font-size: 14px;
        }
        
        .suggested-time-slots {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .suggested-time-btn {
            padding: 6px 12px;
            border: 1px solid var(--primary-color);
            background: white;
            color: var(--primary-color);
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.3s ease;
        }
        
        .suggested-time-btn:hover {
            background: var(--primary-color);
            color: white;
        }
        
        /* Confirmation modal styles */
        .confirmation-modal .modal-content {
            background: white;
            border-radius: 12px;
            max-width: 500px;
            width: 90%;
            max-height: 80vh;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }
        
        .confirmation-header {
            background: linear-gradient(135deg, var(--success-color), #4CAF50);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .success-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
            margin: 0 auto 16px;
        }
        
        .confirmation-header h2 {
            margin: 0;
            font-size: 24px;
        }
        
        .confirmation-body {
            padding: 24px;
        }
        
        .confirmation-number {
            text-align: center;
            margin-bottom: 24px;
            padding: 16px;
            background: var(--bg-light);
            border-radius: 8px;
        }
        
        .confirmation-number label {
            display: block;
            color: var(--text-light);
            font-size: 14px;
            margin-bottom: 8px;
        }
        
        .confirmation-number .number {
            font-size: 24px;
            font-weight: bold;
            color: var(--primary-color);
            letter-spacing: 2px;
        }
        
        .reservation-details {
            margin-bottom: 24px;
        }
        
        .detail-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid var(--border-color);
        }
        
        .detail-item:last-child {
            border-bottom: none;
        }
        
        .detail-item label {
            color: var(--text-light);
            font-size: 14px;
        }
        
        .detail-item span {
            font-weight: 500;
        }
        
        .confirmation-notes {
            background: #f8f9fa;
            padding: 16px;
            border-radius: 6px;
        }
        
        .confirmation-notes h4 {
            margin: 0 0 12px 0;
            color: var(--primary-color);
            font-size: 16px;
        }
        
        .confirmation-notes ul {
            margin: 0;
            padding-left: 20px;
            color: var(--text-light);
        }
        
        .confirmation-notes li {
            margin-bottom: 4px;
            font-size: 14px;
        }
        
        .confirmation-footer {
            padding: 20px 24px;
            background: var(--bg-light);
            display: flex;
            gap: 12px;
            justify-content: center;
        }
        
        .btn-close-modal {
            flex: 1;
            max-width: 150px;
        }
        
        .btn-print {
            flex: 1;
            max-width: 150px;
        }
        
        @media (max-width: 480px) {
            .confirmation-modal .modal-content {
                width: 95%;
                margin: 10px;
            }
            
            .confirmation-header {
                padding: 20px;
            }
            
            .success-icon {
                width: 50px;
                height: 50px;
                font-size: 24px;
            }
            
            .confirmation-header h2 {
                font-size: 20px;
            }
            
            .confirmation-footer {
                flex-direction: column;
            }
            
            .btn-close-modal,
            .btn-print {
                max-width: none;
            }
        }
    `;
    document.head.appendChild(reservationStyles);
    
    // Phone number formatting
    const phoneInputs = document.querySelectorAll('input[type="tel"]');
    phoneInputs.forEach(input => {
        input.addEventListener('input', function() {
            this.value = utils.formatPhone(this.value);
        });
    });
    
    // Email validation
    const emailInputs = document.querySelectorAll('input[type="email"]');
    emailInputs.forEach(input => {
        input.addEventListener('blur', function() {
            if (this.value && !utils.validateEmail(this.value)) {
                this.classList.add('error');
                utils.showToast('올바른 이메일 주소를 입력해주세요.', 'error');
            } else {
                this.classList.remove('error');
            }
        });
    });
    
    // Initialize page
    updateSteps();
    console.log('Reservation page initialized');
});