// assets/js/script.js

$(document).ready(function() {
    
    // Portfolio Filter
    $('.filter-btn').click(function() {
        var filterValue = $(this).data('filter');
        
        // Update active class
        $('.filter-btn').removeClass('active');
        $(this).addClass('active');
        
        // Filter portfolio items
        if (filterValue == 'all') {
            $('.portfolio-item').show();
        } else {
            $('.portfolio-item').each(function() {
                var category = $(this).data('category');
                if (category == filterValue) {
                    $(this).fadeIn();
                } else {
                    $(this).fadeOut();
                }
            });
        }
    });
    
    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        $('.alert-dismissible').fadeOut();
    }, 5000);
    
    // Tooltip initialization
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl)
    });
    
    // Preview image before upload
    $('#gambar, #bukti_transfer').change(function(e) {
        var file = e.target.files[0];
        var reader = new FileReader();
        
        reader.onload = function(e) {
            $('#image-preview').attr('src', e.target.result).show();
        }
        
        if (file) {
            reader.readAsDataURL(file);
        }
    });
    
    // Search functionality
    $('#searchInput').on('keyup', function() {
        var value = $(this).val().toLowerCase();
        $('#dataTable tbody tr').filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
        });
    });
    
    // Confirm delete
    $('.delete-confirm').click(function(e) {
        if(!confirm('Apakah Anda yakin ingin menghapus data ini?')) {
            e.preventDefault();
        }
    });
    
    // Format Rupiah on input
    $('.rupiah').keyup(function(e) {
        var value = $(this).val().replace(/[^,\d]/g, '').toString();
        var split = value.split(',');
        var sisa = split[0].length % 3;
        var rupiah = split[0].substr(0, sisa);
        var ribuan = split[0].substr(sisa).match(/\d{3}/gi);
        
        if (ribuan) {
            var separator = sisa ? '.' : '';
            rupiah += separator + ribuan.join('.');
        }
        
        rupiah = split[1] != undefined ? rupiah + ',' + split[1] : rupiah;
        $(this).val(rupiah);
    });
    
    // Date picker validation
    $('#tanggal_acara').attr('min', new Date().toISOString().split('T')[0]);
    
    // Smooth scroll
    $('a[href*="#"]').on('click', function(e) {
        if (this.hash !== '') {
            e.preventDefault();
            var hash = this.hash;
            $('html, body').animate({
                scrollTop: $(hash).offset().top
            }, 800);
        }
    });
});

// Function for WhatsApp link
function generateWhatsAppLink(phone, message) {
    var url = "https://wa.me/" + phone + "?text=" + encodeURIComponent(message);
    window.open(url, '_blank');
}

// Function to print report
function printReport() {
    window.print();
}

// Function to export table to Excel
function exportToExcel(tableId, filename) {
    var table = document.getElementById(tableId);
    var html = table.outerHTML;
    var url = 'data:application/vnd.ms-excel,' + escape(html);
    var link = document.createElement("a");
    link.download = filename + ".xls";
    link.href = url;
    link.click();
}