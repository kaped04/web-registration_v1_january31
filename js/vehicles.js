document.addEventListener('DOMContentLoaded', function () {
    // Client-side search functionality
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('keyup', function () {
            const searchValue = this.value.toLowerCase();
            const rows = document.querySelectorAll('.data-table tbody tr');

            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchValue) ? '' : 'none';
            });
        });
    }

    // Filter by status
    const filterStatus = document.getElementById('filterStatus');
        // View/Edit/Delete action buttons (per owner) - single event delegation for dynamic/robust binding
        document.querySelector('.data-table tbody').addEventListener('click', function(e) {
            if (e.target.classList.contains('btn-view')) {
                const ownerName = e.target.getAttribute('data-owner');
                fetch('ajax/get_owner_vehicles.php?owner=' + encodeURIComponent(ownerName))
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.vehicles.length > 0) {
                            let html = '';
                            data.vehicles.forEach(vehicle => {
                                let additionalDriverHtml = '';
                                if (vehicle.driverName && vehicle.driverName.trim() !== '') {
                                    additionalDriverHtml = `
                                        <hr style="margin: 18px 0; border: 1px solid #e5e7eb;">
                                        <h4 style="margin-bottom: 12px; color: #374151; font-size:1.15em;">Additional Driver</h4>
                                        <p style="font-size:1.08em;"><strong>Driver Name:</strong> ${vehicle.driverName}</p>
                                        <p style="font-size:1.08em;"><strong>Relationship:</strong> ${vehicle.driverRelationship || 'N/A'}</p>
                                    `;
                                }

                                let ownerDetails = '';
                                const role = vehicle.role;
                                if (role === 'student') {
                                    if (vehicle.course && vehicle.course.toLowerCase() !== 'n/a') ownerDetails += `<p style="font-size:1.08em;"><strong>Course:</strong> ${vehicle.course}</p>`;
                                    if (vehicle.year && vehicle.year.toLowerCase() !== 'n/a') ownerDetails += `<p style="font-size:1.08em;"><strong>Year:</strong> ${vehicle.year}</p>`;
                                    if (vehicle.section && vehicle.section.toLowerCase() !== 'n/a') ownerDetails += `<p style="font-size:1.08em;"><strong>Section:</strong> ${vehicle.section}</p>`;
                                    if (vehicle.academicYear && vehicle.academicYear.toLowerCase() !== 'n/a') ownerDetails += `<p style="font-size:1.08em;"><strong>Academic Year:</strong> ${vehicle.academicYear}</p>`;
                                } else if (role === 'faculty' || role === 'non-teaching') {
                                    if (vehicle.employment_type && vehicle.employment_type.toLowerCase() !== 'n/a') {
                                        let status = vehicle.employment_type.replace(/_/g, ' ').toLowerCase();
                                        status = status.replace(/\b\w/g, c => c.toUpperCase());
                                        if (status.includes('Job')) status = 'Job Hire';
                                        else if (status.includes('Permanent')) status = 'Permanent';
                                        else if (status.includes('Part Time') || status.includes('Part')) status = 'Part Time';
                                        ownerDetails += `<p style="font-size:1.08em;"><strong>Employment Status:</strong> ${status}</p>`;
                                    }
                                }

                                html += `
                                    <div class="vehicle-details-box" style="border:1.5px solid #e5e7eb; border-radius:12px; margin-bottom:24px; padding:28px 32px; background:#f9fafb; width:100%; max-width:700px; min-width:320px; box-sizing:border-box; text-align:left; font-size:1.13em; box-shadow:0 2px 12px rgba(0,0,0,0.04); margin-left:auto; margin-right:auto;">
                                        <div style="display:flex; flex-wrap:wrap; gap:32px 48px; justify-content:space-between; align-items:flex-start;">
                                            <div style="flex:1 1 260px; min-width:220px;">
                                                <p style="font-size:1.13em;"><strong>Plate Number:</strong> ${vehicle.plateNum}</p>
                                                <p style="font-size:1.13em;"><strong>Type:</strong> ${vehicle.vehicleType}</p>
                                                <p style="font-size:1.13em;"><strong>Model:</strong> ${vehicle.model}</p>
                                                <p style="font-size:1.13em;"><strong>Manufacturer:</strong> ${vehicle.manufacturer}</p>
                                                <p style="font-size:1.13em;"><strong>Color:</strong> ${vehicle.color}</p>
                                                <p style="font-size:1.13em;"><strong>Cubic Capacity:</strong> ${vehicle.cubicCapacity || 'N/A'} cc</p>
                                                <p style="font-size:1.13em;"><strong>Fuel Type:</strong> ${vehicle.fuelType || 'N/A'}</p>
                                            </div>
                                            <div style="flex:1 1 260px; min-width:220px;">
                                                <p style="font-size:1.13em;"><strong>RFID Tag:</strong> ${vehicle.stickerID || 'Not Assigned'}</p>
                                                <p style="font-size:1.13em;"><strong>Vehicle Pass ID:</strong> ${vehicle.carpassid || 'Not Assigned'}</p>
                                                ${ownerDetails}
                                            </div>
                                        </div>
                                        ${additionalDriverHtml}
                                    </div>
                                `;
                            });
                            const viewContent = document.getElementById('viewContent');
                            if (viewContent) {
                                viewContent.innerHTML = html;
                                viewContent.style.textAlign = 'center';
                                viewContent.style.width = '100%';
                                viewContent.style.maxWidth = '800px';
                                viewContent.style.margin = '0 auto';
                            }
                            const modalContent = document.querySelector('#viewModal .modal-content');
                            if (modalContent) {
                                modalContent.style.display = 'flex';
                                modalContent.style.flexDirection = 'column';
                                modalContent.style.alignItems = 'center';
                                modalContent.style.width = '100%';
                                modalContent.style.maxWidth = '900px';
                            }
                            document.getElementById('viewModal').style.display = 'flex';
                        } else {
                            alert('Error: ' + (data.message || 'No vehicles found for this owner'));
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Failed to load vehicle data. Please check your connection or try again.');
                    });
            }
            // Edit button
            if (e.target.classList.contains('btn-edit')) {
                const ownerName = e.target.getAttribute('data-owner');
                fetch('ajax/get_owner_vehicles.php?owner=' + encodeURIComponent(ownerName))
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.vehicles.length > 0) {
                            // Remove any previous dropdown to avoid stacking
                            const editContent = document.getElementById('editContent');
                            if (editContent) {
                                const prevDropdown = document.getElementById('editVehicleDropdown');
                                if (prevDropdown) prevDropdown.parentElement.remove();
                            }
                            // Build dropdown for vehicles
                            let dropdownHtml = '<div style="margin-bottom:12px;"><label for="editVehicleDropdown"><strong>Select Vehicle:</strong></label> <select id="editVehicleDropdown">';
                            data.vehicles.forEach((vehicle, idx) => {
                                dropdownHtml += `<option value="${idx}">${vehicle.plateNum} (${vehicle.vehicleType})</option>`;
                            });
                            dropdownHtml += '</select></div>';

                            if (editContent) {
                                editContent.innerHTML = dropdownHtml + editContent.innerHTML;
                            }

                            function populateEditForm(vehicle) {
                                document.getElementById('editPlateNum').value = vehicle.plateNum;
                                document.getElementById('editVehicleType').value = vehicle.vehicleType;
                                document.getElementById('editModel').value = vehicle.model;
                                document.getElementById('editManufacturer').value = vehicle.manufacturer;
                                document.getElementById('editRFID').value = vehicle.stickerID || '';
                                document.getElementById('editColor').value = vehicle.color;
                            }

                            populateEditForm(data.vehicles[0]);

                            document.getElementById('editVehicleDropdown').addEventListener('change', function() {
                                const idx = parseInt(this.value, 10);
                                populateEditForm(data.vehicles[idx]);
                            });

                            document.getElementById('editModal').style.display = 'flex';
                        } else {
                            alert('Error: ' + (data.message || 'No vehicles found for this owner'));
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Failed to load vehicle data. Please check your connection or try again.');
                    });
            }
            // Delete button
            if (e.target.classList.contains('btn-delete')) {
                const ownerName = e.target.getAttribute('data-owner');
                // You may want to implement delete logic here as needed
                // For now, just show a message
                alert('Delete action for owner: ' + ownerName);
            }
        });


        // Edit buttons (per owner, multi-vehicle support)
        document.querySelectorAll('.btn-edit').forEach(btn => {
            btn.addEventListener('click', function () {
                const ownerName = this.getAttribute('data-owner');
                fetch('ajax/get_owner_vehicles.php?owner=' + encodeURIComponent(ownerName))
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.vehicles.length > 0) {
                            // Remove any previous dropdown to avoid stacking
                            const editContent = document.getElementById('editContent');
                            if (editContent) {
                                // Remove previous dropdown if exists
                                const prevDropdown = document.getElementById('editVehicleDropdown');
                                if (prevDropdown) prevDropdown.parentElement.remove();
                            }
                            // Build dropdown for vehicles
                            let dropdownHtml = '<div style="margin-bottom:12px;"><label for="editVehicleDropdown"><strong>Select Vehicle:</strong></label> <select id="editVehicleDropdown">';
                            data.vehicles.forEach((vehicle, idx) => {
                                dropdownHtml += `<option value="${idx}">${vehicle.plateNum} (${vehicle.vehicleType})</option>`;
                            });
                            dropdownHtml += '</select></div>';

                            // Insert dropdown above the form
                            if (editContent) {
                                editContent.innerHTML = dropdownHtml + editContent.innerHTML;
                            }

                            // Helper to populate form fields
                            function populateEditForm(vehicle) {
                                document.getElementById('editPlateNum').value = vehicle.plateNum;
                                document.getElementById('editVehicleType').value = vehicle.vehicleType;
                                document.getElementById('editModel').value = vehicle.model;
                                document.getElementById('editManufacturer').value = vehicle.manufacturer;
                                document.getElementById('editRFID').value = vehicle.stickerID || '';
                                document.getElementById('editColor').value = vehicle.color;
                                // Add more fields as needed
                            }

                            // Initial population
                            populateEditForm(data.vehicles[0]);

                            // Dropdown change event
                            document.getElementById('editVehicleDropdown').addEventListener('change', function() {
                                const idx = parseInt(this.value, 10);
                                populateEditForm(data.vehicles[idx]);
                            });

                            // Show modal
                            document.getElementById('editModal').style.display = 'flex';
                        } else {
                            alert('Error: ' + (data.message || 'No vehicles found for this owner'));
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Failed to load vehicle data. Please check your connection or try again.');
                    });
            });
        });

        // Delete buttons
        document.querySelectorAll('.btn-delete').forEach(btn => {
            btn.addEventListener('click', function () {
                const plateNum = this.getAttribute('data-plate');
                const deleteModal = document.getElementById('deleteVehicleModal');
                if (deleteModal) {
                    document.getElementById('deleteVehiclePlateNum').value = plateNum;
                    // Updated to flex for centering
                    deleteModal.style.display = 'flex';
                }
            });
        });

            // View Violations buttons
            document.querySelectorAll('.violation-badge').forEach(badge => {
                badge.addEventListener('click', function () {
                    const plateNum = this.getAttribute('data-plate');
                    viewViolations(plateNum);
                });
            });

            // Close modals - Updated logic
        document.querySelectorAll('.close, .btn-cancel').forEach(btn => {
            btn.addEventListener('click', function () {
                // Find the closest parent modal
                const modal = this.closest('.modal');
                if (modal) {
                    // FIX: Set to 'none' to actually hide the modal
                    modal.style.display = 'none'; 
                }
                
                // Clear all password fields when a modal is closed for security
                const pwFields = document.querySelectorAll('input[type="password"]');
                pwFields.forEach(f => f.value = '');
            });
        });

        // Close on click outside - Correct as is
        window.addEventListener('click', function (event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        });

    // Handle vehicle type change for add form
    const addVehicleType = document.getElementById('addVehicleType');
    if (addVehicleType) {
        addVehicleType.addEventListener('change', function () {
            const type = this.value;
            const addCubicCapacity = document.getElementById('addCubicCapacity');
            const addNumWheelsSelect = document.getElementById('addNumWheels'); // Assuming 'addNumWheels' is the select
            const addNumWheelsInput = document.getElementById('addNumWheelsInput'); // New input for 'Other'
            const addOtherVehicleType = document.getElementById('addOtherVehicleType');

            if (type === 'Car') {
                addOtherVehicleType.classList.add('hidden');
                addOtherVehicleType.disabled = true;
                addOtherVehicleType.value = '';

                addNumWheelsSelect.classList.remove('hidden');
                addNumWheelsSelect.disabled = false; // Enabled but usually fixed to 4 in registration. Here maybe allow change if admin wants? 
                // Registration.js locks it. Let's lock it here too for consistency if standard types.
                addNumWheelsSelect.value = '4';
                addNumWheelsSelect.disabled = true; // Lock it

                addNumWheelsInput.classList.add('hidden');
                addNumWheelsInput.disabled = true;
                addNumWheelsInput.value = '';

                addCubicCapacity.placeholder = 'Not applicable';
                addCubicCapacity.disabled = true;
                addCubicCapacity.value = '';

            } else if (type === 'Motorcycle') {
                addOtherVehicleType.classList.add('hidden');
                addOtherVehicleType.disabled = true;
                addOtherVehicleType.value = '';

                addNumWheelsSelect.classList.remove('hidden');
                addNumWheelsSelect.value = '2';
                addNumWheelsSelect.disabled = true; // Lock it

                addNumWheelsInput.classList.add('hidden');
                addNumWheelsInput.disabled = true;
                addNumWheelsInput.value = '';

                addCubicCapacity.placeholder = 'Enter cubic capacity (cc)';
                addCubicCapacity.disabled = false;

            } else if (type === 'Other') {
                addOtherVehicleType.classList.remove('hidden');
                addOtherVehicleType.disabled = false; // Enable it

                // Toggle to input
                addNumWheelsSelect.classList.add('hidden');
                addNumWheelsSelect.disabled = true;
                addNumWheelsSelect.value = '';

                addNumWheelsInput.classList.remove('hidden');
                addNumWheelsInput.disabled = false;
                addNumWheelsInput.required = true;

                addCubicCapacity.placeholder = 'Enter cubic capacity (if applicable)';
                addCubicCapacity.disabled = false;
            } else {
                // Reset
                addOtherVehicleType.classList.add('hidden');
                addOtherVehicleType.disabled = true;

                addNumWheelsSelect.classList.remove('hidden');
                addNumWheelsSelect.disabled = false;

                addNumWheelsInput.classList.add('hidden');
                addNumWheelsInput.disabled = true;

                addCubicCapacity.disabled = true;
            }
        });
    }

    // Action Buttons Logic

    // Save Edit
    const saveEditBtn = document.getElementById('saveEdit');
    if (saveEditBtn) {
        saveEditBtn.addEventListener('click', function () {
            handleFormSubmit('editForm', 'editVehicleAdminPassword', 'ajax/update_vehicle.php', 'editModal', 'Vehicle updated successfully!');
        });
    }

    // Save Add
    const saveAddBtn = document.getElementById('saveAdd');
    if (saveAddBtn) {
        saveAddBtn.addEventListener('click', function () {
            handleFormSubmit('addForm', 'addVehicleAdminPassword', 'ajax/add_vehicle.php', 'addModal', 'Vehicle added successfully!');
        });
    }

    // Delete Vehicle Action
    const confirmDeleteBtn = document.getElementById('confirmDeleteVehicleBtn');
    if (confirmDeleteBtn) {
        confirmDeleteBtn.addEventListener('click', function () {
            const adminPassword = document.getElementById('deleteVehicleAdminPassword').value;
            const plateNum = document.getElementById('deleteVehiclePlateNum').value;

            if (!adminPassword) {
                alert('Please enter your admin password');
                return;
            }

            verifyAdminPassword(adminPassword)
                .then(success => {
                    if (success) {
                        const formData = new FormData();
                        formData.append('plateNum', plateNum);

                        fetch('ajax/delete_vehicle.php', {
                            method: 'POST',
                            body: formData
                        })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    alert('Vehicle deleted successfully!');
                                    document.getElementById('deleteVehicleModal').style.display = 'none';
                                    document.getElementById('deleteVehicleAdminPassword').value = '';
                                    // Reload page to refresh vehicle list
                                    window.location.reload();
                                } else {
                                    alert('Error: ' + data.message);
                                }
                            })
                            .catch(error => {
                                console.error('Error:', error);
                                alert('Failed to delete vehicle');
                            });
                    }
                });
        });
    }

    // Resolve Violation Delegation
    const viewContent = document.getElementById('viewContent');
    if (viewContent) {
        viewContent.addEventListener('click', function (e) {
            if (e.target.classList.contains('btn-resolve')) {
                const violationID = e.target.getAttribute('data-id');
                resolveViolation(violationID);
            }
        });
    }

});

// Helper Function for Form Submits
function handleFormSubmit(formId, passwordId, url, modalId, successMsg) {
    const adminPassword = document.getElementById(passwordId).value;

    if (!adminPassword) {
        alert('Please enter your admin password');
        return;
    }

    verifyAdminPassword(adminPassword)
        .then(success => {
            if (success) {
                const formData = new FormData(document.getElementById(formId));
                fetch(url, {
                    method: 'POST',
                    body: formData
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert(successMsg);
                            document.getElementById(modalId).style.display = 'none';
                            location.reload();
                        } else {
                            alert('Error: ' + data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Failed to process request');
                    });
            }
        });
}

function verifyAdminPassword(password) {
    return fetch('ajax/verify_admin.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `password=${encodeURIComponent(password)}`
    })
        .then(response => response.json())
        .then(result => {
            if (!result.success) {
                alert(result.message || 'Invalid admin password');
                return false;
            }
            return true;
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to verify admin password');
            return false;
        });
}


function viewVehicle(plateNum) {
    fetch('ajax/get_vehicle.php?plateNum=' + plateNum)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                let additionalDriverHtml = '';
                if (data.vehicle.driverName && data.vehicle.driverName.trim() !== '') {
                    additionalDriverHtml = `
                        <hr style="margin: 15px 0; border: 1px solid #e5e7eb;">
                        <h4 style="margin-bottom: 10px; color: #374151;">Additional Driver</h4>
                        <p><strong>Driver Name:</strong> ${data.vehicle.driverName}</p>
                        <p><strong>Relationship:</strong> ${data.vehicle.driverRelationship || 'N/A'}</p>
                    `;
                }

                                let ownerDetails = '';
                                const role = data.vehicle.role;
                                if (role === 'student') {
                                    if (data.vehicle.course && data.vehicle.course.toLowerCase() !== 'n/a') ownerDetails += `<p><strong>Course:</strong> ${data.vehicle.course}</p>`;
                                    if (data.vehicle.year && data.vehicle.year.toLowerCase() !== 'n/a') ownerDetails += `<p><strong>Year:</strong> ${data.vehicle.year}</p>`;
                                    if (data.vehicle.section && data.vehicle.section.toLowerCase() !== 'n/a') ownerDetails += `<p><strong>Section:</strong> ${data.vehicle.section}</p>`;
                                    if (data.vehicle.academicYear && data.vehicle.academicYear.toLowerCase() !== 'n/a') ownerDetails += `<p><strong>Academic Year:</strong> ${data.vehicle.academicYear}</p>`;
                                } else if (role === 'faculty' || role === 'non-teaching') {
                                    if (data.vehicle.employment_type && data.vehicle.employment_type.toLowerCase() !== 'n/a') {
                                        let status = data.vehicle.employment_type.replace(/_/g, ' ').toLowerCase();
                                        status = status.replace(/\b\w/g, c => c.toUpperCase());
                                        if (status.includes('Job')) status = 'Job Hire';
                                        else if (status.includes('Permanent')) status = 'Permanent';
                                        else if (status.includes('Part Time') || status.includes('Part')) status = 'Part Time';
                                        ownerDetails += `<p><strong>Employment Status:</strong> ${status}</p>`;
                                    }
                                }
                                document.getElementById('viewContent').innerHTML = `
                        <p><strong>Plate Number:</strong> ${data.vehicle.plateNum}</p>
                        <p><strong>Owner:</strong> ${data.vehicle.fName || ''} ${data.vehicle.lName || ''}</p>
                        <p><strong>Email:</strong> ${data.vehicle.email || 'N/A'}</p>
                        <p><strong>Type:</strong> ${data.vehicle.vehicleType}</p>
                        <p><strong>Model:</strong> ${data.vehicle.model}</p>
                        <p><strong>Manufacturer:</strong> ${data.vehicle.manufacturer}</p>
                        <p><strong>Color:</strong> ${data.vehicle.color}</p>
                        <p><strong>Cubic Capacity:</strong> ${data.vehicle.cubicCapacity || 'N/A'} cc</p>
                        <p><strong>Fuel Type:</strong> ${data.vehicle.fuelType || 'N/A'}</p>
                        <p><strong>RFID Tag:</strong> ${data.vehicle.stickerID || 'Not Assigned'}</p>
                        <p><strong>Car Pass ID:</strong> ${data.vehicle.carpassid || 'Not Assigned'}</p>
                        ${ownerDetails}
                        ${additionalDriverHtml}
                    `;
                // Center the vehicle details inside the modal
                const content = document.getElementById('viewContent');
                if (content) {
                  content.style.textAlign = 'center';
                }
                const modalContent = document.querySelector('#viewModal .modal-content');
                if (modalContent) {
                  modalContent.style.display = 'flex';
                  modalContent.style.flexDirection = 'column';
                  modalContent.style.alignItems = 'center';
                }
                document.getElementById('viewModal').style.display = 'flex';
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to load vehicle data');
        });
}

function editVehicle(plateNum) {
    fetch('ajax/get_vehicle.php?plateNum=' + plateNum)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('editPlateNum').value = data.vehicle.plateNum;
                document.getElementById('editVehicleType').value = data.vehicle.vehicleType;
                document.getElementById('editModel').value = data.vehicle.model;
                document.getElementById('editManufacturer').value = data.vehicle.manufacturer;
                document.getElementById('editRFID').value = data.vehicle.rfid;
                document.getElementById('editColor').value = data.vehicle.color;
                document.getElementById('editModal').style.display = 'block';
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to load vehicle data');
        });
}

function viewViolations(plateNum) {
    fetch('ajax/get_violations.php?plateNum=' + plateNum)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                let violationsHtml = '<h4>Violations for ' + plateNum + '</h4>';
                if (data.violations.length > 0) {
                    data.violations.forEach(violation => {
                        violationsHtml += `
                  <div class="violation-item">
                    <p><strong>Type:</strong> ${violation.violationType}</p>
                    <p><strong>Description:</strong> ${violation.description}</p>
                    <p><strong>Date:</strong> ${violation.violationDate}</p>
                    <button class="btn-resolve" data-id="${violation.violationID}">Resolve</button>
                  </div>`;
                    });
                } else {
                    violationsHtml += '<p>No pending violations.</p>';
                }
                document.getElementById('viewContent').innerHTML = violationsHtml;
                document.getElementById('viewModal').style.display = 'block';
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to load violations');
        });
}

function resolveViolation(violationID) {
    if (confirm('Are you sure you want to resolve this violation?')) {
        fetch('ajax/resolve_violation.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `violationID=${violationID}`
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Violation resolved successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to resolve violation');
            });
    }
}
