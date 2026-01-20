// Event type configurations with dynamic questions
const eventConfigs = {
    wedding: {
        name: 'Wedding',
        questions: [
            { id: 'eventDate', label: 'Wedding Date', type: 'date', required: true },
            { id: 'eventDays', label: 'Number of Days', type: 'select', options: ['1 Day', '2 Days', '3 Days', 'More'], required: true },
            { id: 'ceremonyLocation', label: 'Ceremony Location', type: 'text', required: true },
            { id: 'receptionLocation', label: 'Reception Location', type: 'text', required: false },
            { id: 'guestsCount', label: 'Expected Number of Guests', type: 'number', required: true },
            { id: 'photographers', label: 'Number of Photographers Needed', type: 'select', options: ['1', '2', '3', '4+'], required: true },
            { id: 'videography', label: 'Do you need videography?', type: 'checkbox', options: ['Yes, include videography'], required: false },
            { id: 'preWedding', label: 'Pre-wedding shoot required?', type: 'checkbox', options: ['Yes, pre-wedding shoot'], required: false },
            { id: 'specialRequests', label: 'Special Requests or Requirements', type: 'textarea', required: false }
        ]
    },
    engagement: {
        name: 'Engagement',
        questions: [
            { id: 'eventDate', label: 'Preferred Date', type: 'date', required: true },
            { id: 'eventDays', label: 'Duration', type: 'select', options: ['Half Day (3-4 hours)', 'Full Day (6-8 hours)'], required: true },
            { id: 'location', label: 'Preferred Location', type: 'text', required: true },
            { id: 'photographers', label: 'Number of Photographers', type: 'select', options: ['1', '2'], required: true },
            { id: 'outfitChanges', label: 'Number of Outfit Changes', type: 'select', options: ['1', '2', '3', '4+'], required: false },
            { id: 'specialRequests', label: 'Special Requests', type: 'textarea', required: false }
        ]
    },
    maternity: {
        name: 'Maternity',
        questions: [
            { id: 'eventDate', label: 'Preferred Date', type: 'date', required: true },
            { id: 'eventDays', label: 'Session Duration', type: 'select', options: ['1 Hour', '2 Hours', '3 Hours', 'Full Day'], required: true },
            { id: 'location', label: 'Preferred Location', type: 'text', required: true },
            { id: 'photographers', label: 'Number of Photographers', type: 'select', options: ['1', '2'], required: true },
            { id: 'familyMembers', label: 'Family Members to Include', type: 'text', required: false },
            { id: 'specialRequests', label: 'Special Requests', type: 'textarea', required: false }
        ]
    },
    birthday: {
        name: 'Birthday',
        questions: [
            { id: 'eventDate', label: 'Birthday Date', type: 'date', required: true },
            { id: 'eventDays', label: 'Event Duration', type: 'select', options: ['2 Hours', '4 Hours', '6 Hours', 'Full Day'], required: true },
            { id: 'location', label: 'Event Location', type: 'text', required: true },
            { id: 'age', label: 'Age Celebrating', type: 'number', required: false },
            { id: 'guestsCount', label: 'Expected Number of Guests', type: 'number', required: true },
            { id: 'photographers', label: 'Number of Photographers', type: 'select', options: ['1', '2', '3'], required: true },
            { id: 'eventTheme', label: 'Event Theme', type: 'text', required: false },
            { id: 'specialRequests', label: 'Special Requests', type: 'textarea', required: false }
        ]
    },
    corporate: {
        name: 'Corporate Event',
        questions: [
            { id: 'eventDate', label: 'Event Date', type: 'date', required: true },
            { id: 'eventDays', label: 'Event Duration', type: 'select', options: ['Half Day', 'Full Day', '2 Days', '3+ Days'], required: true },
            { id: 'location', label: 'Event Location', type: 'text', required: true },
            { id: 'eventType', label: 'Type of Corporate Event', type: 'select', options: ['Conference', 'Seminar', 'Product Launch', 'Annual Meeting', 'Team Building', 'Other'], required: true },
            { id: 'attendeesCount', label: 'Expected Number of Attendees', type: 'number', required: true },
            { id: 'photographers', label: 'Number of Photographers', type: 'select', options: ['1', '2', '3', '4+'], required: true },
            { id: 'videography', label: 'Do you need videography?', type: 'checkbox', options: ['Yes, include videography'], required: false },
            { id: 'specialRequests', label: 'Special Requirements', type: 'textarea', required: false }
        ]
    },
    graduation: {
        name: 'Graduation',
        questions: [
            { id: 'eventDate', label: 'Graduation Date', type: 'date', required: true },
            { id: 'eventDays', label: 'Coverage Duration', type: 'select', options: ['Ceremony Only (2-3 hours)', 'Full Day (6-8 hours)'], required: true },
            { id: 'location', label: 'Event Location', type: 'text', required: true },
            { id: 'institution', label: 'Institution Name', type: 'text', required: false },
            { id: 'photographers', label: 'Number of Photographers', type: 'select', options: ['1', '2'], required: true },
            { id: 'familyPhotos', label: 'Family Photo Session Required?', type: 'checkbox', options: ['Yes, family photos'], required: false },
            { id: 'specialRequests', label: 'Special Requests', type: 'textarea', required: false }
        ]
    }
};

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('formModal');
    const form = document.getElementById('eventForm');
    const closeModal = document.querySelector('.close-modal');
    
    // Check if form was already submitted (prevent resubmission on page reload)
    const formSubmitted = modal && modal.querySelector('.success-message');
    const urlParams = new URLSearchParams(window.location.search);
    const submitted = urlParams.get('submitted') === '1';

    // Show modal when page loads (only if form not submitted)
    if (modal && !formSubmitted && !submitted && !modal.classList.contains('show')) {
        setTimeout(() => {
            modal.classList.add('show');
        }, 500);
    } else if (formSubmitted || submitted) {
        // Hide modal if already submitted
        modal.classList.remove('show');
    }

    // Close modal when clicking X
    if (closeModal) {
        closeModal.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            modal.classList.remove('show');
            // If form was submitted, reload page without form data
            if (formSubmitted || submitted) {
                window.location.href = window.location.pathname;
            }
        });
    }

    // Close modal when clicking outside (but not if form is submitted)
    if (modal) {
        modal.addEventListener('click', (e) => {
            if (e.target === modal && !formSubmitted && !submitted) {
                modal.classList.remove('show');
            }
        });
    }

    // Initialize form with event type selection
    if (form && !formSubmitted && !submitted) {
        initializeForm();
        // Handle form submission
        form.addEventListener('submit', handleFormSubmit);
    }
});

function initializeForm() {
    const form = document.getElementById('eventForm');
    if (!form) return;
    
    // Set form action and method
    form.action = '';
    form.method = 'POST';
    form.innerHTML = '';

    // Event Type Selection
    const eventTypeGroup = createFormGroup('eventType', 'What kind of event?', 'select', {
        options: Object.keys(eventConfigs).map(key => ({
            value: key,
            label: eventConfigs[key].name
        })),
        required: true
    });
    form.appendChild(eventTypeGroup);

    // Add event listener to event type to update form dynamically
    const eventTypeSelect = eventTypeGroup.querySelector('select');
    eventTypeSelect.addEventListener('change', (e) => {
        updateFormQuestions(e.target.value);
    });

    // Initial questions (common to all)
    addCommonQuestions(form);

    // Add submit button
    const submitBtn = document.createElement('button');
    submitBtn.type = 'submit';
    submitBtn.className = 'submit-btn';
    submitBtn.textContent = 'Submit Requirements';
    form.appendChild(submitBtn);
}

function addCommonQuestions(form) {
    // Client Name
    const nameGroup = createFormGroup('clientName', 'Your Name', 'text', { required: true });
    form.appendChild(nameGroup);

    // Email
    const emailGroup = createFormGroup('clientEmail', 'Email Address', 'email', { required: true });
    form.appendChild(emailGroup);

    // Phone
    const phoneGroup = createFormGroup('clientPhone', 'Phone Number', 'tel', { required: true });
    form.appendChild(phoneGroup);

    // Best time for call
    const callTimeGroup = createFormGroup('bestCallTime', 'Best Time for a Call', 'select', {
        options: [
            { value: 'early_morning', label: 'Early Morning (8:00 AM - 10:00 AM)' },
            { value: 'morning', label: 'Morning (10:00 AM - 12:00 PM)' },
            { value: 'afternoon_early', label: 'Early Afternoon (12:00 PM - 2:00 PM)' },
            { value: 'afternoon', label: 'Afternoon (2:00 PM - 4:00 PM)' },
            { value: 'late_afternoon', label: 'Late Afternoon (4:00 PM - 6:00 PM)' },
            { value: 'evening', label: 'Evening (6:00 PM - 8:00 PM)' },
            { value: 'late_evening', label: 'Late Evening (8:00 PM - 9:00 PM)' },
            { value: 'weekend_morning', label: 'Weekend Morning (9:00 AM - 12:00 PM)' },
            { value: 'weekend_afternoon', label: 'Weekend Afternoon (12:00 PM - 5:00 PM)' },
            { value: 'flexible', label: 'Flexible - Any Time' },
            { value: 'custom', label: 'Custom Time (Specify in message)' }
        ],
        required: true
    });
    form.appendChild(callTimeGroup);
    
    // Add preferred day selection
    const preferredDayGroup = createFormGroup('preferredDay', 'Preferred Day', 'select', {
        options: [
            { value: 'any', label: 'Any Day' },
            { value: 'weekday', label: 'Weekday (Monday - Friday)' },
            { value: 'weekend', label: 'Weekend (Saturday - Sunday)' },
            { value: 'monday', label: 'Monday' },
            { value: 'tuesday', label: 'Tuesday' },
            { value: 'wednesday', label: 'Wednesday' },
            { value: 'thursday', label: 'Thursday' },
            { value: 'friday', label: 'Friday' },
            { value: 'saturday', label: 'Saturday' },
            { value: 'sunday', label: 'Sunday' }
        ],
        required: false
    });
    form.appendChild(preferredDayGroup);
}

function updateFormQuestions(eventType) {
    const form = document.getElementById('eventForm');
    const config = eventConfigs[eventType];
    
    if (!config) return;

    // Remove existing dynamic questions (keep event type, common questions, and submit button)
    const eventTypeGroup = form.querySelector('[data-group="eventType"]');
    const commonQuestions = form.querySelectorAll('[data-group^="client"], [data-group="bestCallTime"]');
    const submitBtn = form.querySelector('.submit-btn');
    
    // Remove old dynamic questions
    const oldDynamicQuestions = form.querySelectorAll('[data-dynamic="true"]');
    oldDynamicQuestions.forEach(q => q.remove());

    // Insert new dynamic questions before submit button
    config.questions.forEach(question => {
        const questionGroup = createQuestionGroup(question);
        questionGroup.setAttribute('data-dynamic', 'true');
        form.insertBefore(questionGroup, submitBtn);
    });
}

function createQuestionGroup(question) {
    if (question.type === 'checkbox') {
        return createFormGroup(question.id, question.label, 'checkbox', {
            options: question.options,
            required: question.required
        });
    } else if (question.type === 'select') {
        return createFormGroup(question.id, question.label, 'select', {
            options: question.options.map(opt => ({ value: opt, label: opt })),
            required: question.required
        });
    } else if (question.type === 'textarea') {
        return createFormGroup(question.id, question.label, 'textarea', {
            required: question.required
        });
    } else {
        return createFormGroup(question.id, question.label, question.type, {
            required: question.required
        });
    }
}

function createFormGroup(id, label, type, options = {}) {
    const group = document.createElement('div');
    group.className = 'form-group';
    group.setAttribute('data-group', id);

    const labelEl = document.createElement('label');
    labelEl.textContent = label;
    if (options.required) {
        labelEl.innerHTML += ' <span style="color: red;">*</span>';
    }
    group.appendChild(labelEl);

    let input;

    if (type === 'select') {
        input = document.createElement('select');
        input.id = id;
        input.name = id;
        if (options.required) input.required = true;
        
        // Add placeholder option
        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = 'Please select...';
        placeholder.disabled = true;
        placeholder.selected = true;
        input.appendChild(placeholder);

        // Add options
        options.options.forEach(opt => {
            const option = document.createElement('option');
            option.value = typeof opt === 'string' ? opt : opt.value;
            option.textContent = typeof opt === 'string' ? opt : opt.label;
            input.appendChild(option);
        });
    } else if (type === 'checkbox') {
        const checkboxContainer = document.createElement('div');
        checkboxContainer.className = 'checkbox-group';
        
        options.options.forEach(opt => {
            const checkboxItem = document.createElement('div');
            checkboxItem.className = 'checkbox-item';
            
            const checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.id = `${id}_${opt}`;
            checkbox.name = id;
            checkbox.value = opt;
            
            const checkboxLabel = document.createElement('label');
            checkboxLabel.htmlFor = `${id}_${opt}`;
            checkboxLabel.textContent = opt;
            
            checkboxItem.appendChild(checkbox);
            checkboxItem.appendChild(checkboxLabel);
            checkboxContainer.appendChild(checkboxItem);
        });
        
        group.appendChild(checkboxContainer);
        return group;
    } else if (type === 'textarea') {
        input = document.createElement('textarea');
        input.id = id;
        input.name = id;
        if (options.required) input.required = true;
    } else {
        input = document.createElement('input');
        input.type = type;
        input.id = id;
        input.name = id;
        if (options.required) input.required = true;
    }

    if (input) {
        group.appendChild(input);
    }

    return group;
}

function handleFormSubmit(e) {
    e.preventDefault();
    
    const form = e.target;
    
    // Prevent multiple submissions
    const submitBtn = form.querySelector('.submit-btn');
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.textContent = 'Submitting...';
    }
    
    // Validate form
    if (!form.checkValidity()) {
        form.reportValidity();
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Submit Requirements';
        }
        return;
    }

    // Collect checkbox values and add to form data
    const formData = new FormData(form);
    
    // Collect all checkbox values
    form.querySelectorAll('input[type="checkbox"]:checked').forEach(checkbox => {
        if (formData.has(checkbox.name)) {
            // If checkbox name already exists, append value
            const existing = formData.get(checkbox.name);
            formData.set(checkbox.name, existing + ', ' + checkbox.value);
        } else {
            formData.append(checkbox.name, checkbox.value);
        }
    });

    // Submit form to PHP with submitted parameter
    form.action = window.location.pathname + '?submitted=1';
    form.submit();
}

// Success message is now handled by PHP

// Smooth scroll for scroll indicator
document.querySelector('.scroll-indicator')?.addEventListener('click', () => {
    window.scrollTo({
        top: window.innerHeight,
        behavior: 'smooth'
    });
});

// Smooth scroll for anchor links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        const href = this.getAttribute('href');
        if (href !== '#' && href.length > 1) {
            e.preventDefault();
            const target = document.querySelector(href);
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        }
    });
});

// Scroll to contact section after form submission if there's a hash
if (window.location.hash === '#contact') {
    setTimeout(() => {
        const contactSection = document.querySelector('#contact');
        if (contactSection) {
            contactSection.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    }, 100);
}
