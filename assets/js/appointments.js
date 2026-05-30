/**
 * Appointments Module
 * Reusable functions for doctor schedule lookups and client-side time formatters.
 */

const AppointmentScheduler = {
    /**
     * Reusable handler to fetch available slots and render them dynamically in a grid
     */
    fetchSlots: function(doctorId, date, spinnerSelector, containerSelector, gridSelector, timeInputSelector) {
        const spinner = $(spinnerSelector);
        const container = $(containerSelector);
        const grid = $(gridSelector);
        const timeInput = $(timeInputSelector);

        if (!doctorId || !date) {
            container.hide();
            timeInput.val('');
            return;
        }

        // Show loading spinner
        spinner.css('display', 'flex').show();
        container.hide();
        timeInput.val('');

        $.ajax({
            url: '../api/get_availability.php',
            type: 'GET',
            data: {
                doctor_id: doctorId,
                date: date
            },
            dataType: 'json',
            success: function(slots) {
                spinner.hide();
                container.show();
                grid.empty();

                if (slots.length === 0) {
                    grid.html('<p class="empty-state w-100">No available time slots found for this date.</p>');
                    return;
                }

                // Render slots buttons
                slots.forEach(slot => {
                    // Convert "09:00" to "9:00 AM" display
                    const displayTime = AppointmentScheduler.formatTimeSlot(slot);
                    
                    const button = $('<button></button>')
                        .attr('type', 'button')
                        .addClass('slot-btn')
                        .text(displayTime)
                        .attr('data-value', slot + ':00'); // SQL TIME format

                    button.on('click', function(e) {
                        e.preventDefault();
                        grid.find('.slot-btn').removeClass('selected');
                        button.addClass('selected');
                        timeInput.val(button.attr('data-value'));
                    });

                    grid.append(button);
                });
            },
            error: function(xhr, status, error) {
                spinner.hide();
                container.show();
                grid.html('<p class="alert alert--danger">Failed to retrieve availability slots.</p>');
            }
        });
    },

    /**
     * Format 24h HH:MM to 12h HH:MM AM/PM
     */
    formatTimeSlot: function(slotStr) {
        const parts = slotStr.split(':');
        const hour = parseInt(parts[0]);
        const min = parts[1];
        const ampm = hour >= 12 ? 'PM' : 'AM';
        const displayHour = hour % 12 || 12;
        return `${displayHour}:${min} ${ampm}`;
    }
};
