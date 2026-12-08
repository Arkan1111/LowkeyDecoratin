<footer class="cd-footer">

    <div class="cd-footer-grid">

        <div class="cd-footer-brand">

            <h3>Lowkey Decoration</h3>
            <span>WEDDING ORGANIZER</span>

            <p>
                Spesialis floral architecture dan dekorasi
                wedding dengan desain kontemporer bernuansa
                elegan, harmonisasi antara keindahan dan
                estetika dalam setiap selebrasi.
            </p>

        </div>

        <div>
            <h4>Studio & Atelier</h4>
            <p>Jakarta Atelier</p>
            <p>Karawang Atelier</p>
            <p>Bandung Regional</p>
        </div>

        <div>
            <h4>Eksplorasi</h4>
            <a href="{{ route('customer.packages') }}">Katalog Paket</a>
            <a href="{{ route('customer.inspirations') }}">Inspiration Board</a>
            <a href="{{ route('customer.cek-kuota') }}">Cek Jadwal & Kuota</a>
            <a href="{{ route('customer.reservations.index') }}">Riwayat Reservasi</a>
        </div>

        <div>
            <h4>Hubungi Kami</h4>
            <p>Diskusikan rancangan spesial wedding impian Anda.</p>

            <a
                href="https://wa.me/6282252539165"
                class="cd-footer-contact"
                target="_blank"
                rel="noopener noreferrer">
                <img
                    src="{{ Vite::asset('resources/images/whatsapp.png') }}"
                    alt="Lowkey Decoration"
                    style="width: 18px !important; height: 18px !important; object-fit: contain;">
                <span>Lowkey Decoration</span>
            </a>
        </div>

    </div>

    <div class="cd-footer-bottom">
        <span>© 2026 Lowkey Decoration. All rights reserved.</span>
        <span>Syarat & Ketentuan · Kebijakan Privasi</span>
    </div>

</footer>