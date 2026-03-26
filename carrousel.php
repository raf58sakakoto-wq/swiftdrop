<?php
// carrousel.php - Carrousel d'images animées SwiftDrop
?>

<style>
.carousel-container {
    max-width: 600px;
    width: 100%;
    background: white;
    border-radius: 30px;
    box-shadow: 0 25px 50px rgba(0,0,0,0.3);
    overflow: hidden;
    padding: 30px;
    margin: 0 auto;
}

.carousel {
    position: relative;
    width: 100%;
    height: 350px;
    overflow: hidden;
    border-radius: 20px;
    background: #FFF2EC;
}

.carousel-images {
    display: flex;
    transition: transform 0.5s ease-in-out;
    height: 100%;
}

.carousel-slide {
    min-width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.carousel-slide svg {
    width: 90%;
    height: 90%;
}

.carousel-indicators {
    display: flex;
    justify-content: center;
    gap: 10px;
    margin: 20px 0;
}

.indicator {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: #FFD6C0;
    cursor: pointer;
    transition: all 0.3s;
}

.indicator.active {
    background: #F45B1A;
    transform: scale(1.3);
}

.carousel-controls {
    display: flex;
    justify-content: center;
    gap: 20px;
}

.control-btn {
    background: #F45B1A;
    color: white;
    border: none;
    width: 50px;
    height: 50px;
    border-radius: 50%;
    font-size: 20px;
    cursor: pointer;
    transition: all 0.3s;
    box-shadow: 0 5px 15px rgba(244,91,26,0.3);
}

.control-btn:hover {
    background: #D94E10;
    transform: scale(1.1);
}

.slide-caption {
    text-align: center;
    margin-top: 15px;
    color: #666;
    font-size: 16px;
    font-weight: 500;
}
</style>

<div class="carousel-container">
    <h1 style="text-align: center; color: #F45B1A; margin-bottom: 20px;">Swift<span style="color: #F45B1A;">Drop</span></h1>
    
    <div class="carousel">
        <div class="carousel-images" id="carouselImages">
            <!-- Slide 1: Livreur à moto -->
            <div class="carousel-slide">
                <svg viewBox="0 0 200 200">
                    <path d="M20 150 L180 150" stroke="#FFD6C0" stroke-width="4" stroke-dasharray="5 5"/>
                    <circle cx="70" cy="140" r="12" fill="#333"/>
                    <circle cx="130" cy="140" r="12" fill="#333"/>
                    <rect x="80" y="100" width="40" height="20" rx="5" fill="#F45B1A"/>
                    <circle cx="100" cy="90" r="12" fill="#333"/>
                    <rect x="95" y="100" width="10" height="25" fill="#333"/>
                    <circle cx="100" cy="85" r="8" fill="#F45B1A"/>
                    <rect x="115" y="105" width="15" height="10" fill="#1DB954" rx="2"/>
                    <animateTransform attributeName="transform" type="translate" values="0,0; 5,0; 0,0" dur="2s" repeatCount="indefinite"/>
                </svg>
            </div>

            <!-- Slide 2: Création de demande -->
            <div class="carousel-slide">
                <svg viewBox="0 0 200 200">
                    <rect x="40" y="20" width="120" height="160" rx="15" fill="#333"/>
                    <rect x="50" y="30" width="100" height="140" rx="8" fill="white"/>
                    <text x="100" y="60" font-size="8" text-anchor="middle">📍 Lieu d'enlèvement</text>
                    <rect x="60" y="70" width="80" height="15" rx="5" fill="#FFD6C0"/>
                    <text x="100" y="100" font-size="8" text-anchor="middle">🏁 Destination</text>
                    <rect x="60" y="110" width="80" height="15" rx="5" fill="#FFD6C0"/>
                    <rect x="60" y="135" width="40" height="25" rx="3" fill="#F45B1A"/>
                    <text x="80" y="150" font-size="10" fill="white">📸</text>
                    <text x="100" y="175" font-size="8" text-anchor="middle">➡️ Suivant</text>
                    <circle cx="150" cy="175" r="5" fill="#1DB954">
                        <animate attributeName="r" values="5;8;5" dur="1.5s" repeatCount="indefinite"/>
                    </circle>
                </svg>
            </div>

            <!-- Slide 3: Choix du livreur -->
            <div class="carousel-slide">
                <svg viewBox="0 0 200 200">
                    <rect x="20" y="30" width="160" height="40" rx="8" fill="#FFF2EC"/>
                    <circle cx="35" cy="50" r="12" fill="#F45B1A">
                        <animate attributeName="r" values="12;15;12" dur="2s" repeatCount="indefinite"/>
                    </circle>
                    <text x="30" y="55" font-size="8" fill="white">K</text>
                    <text x="55" y="50" font-size="10">Koffi ⭐ 4.9</text>
                    <text x="140" y="50" font-size="10" fill="#F45B1A">1 800 F</text>
                    
                    <rect x="20" y="80" width="160" height="40" rx="8" fill="#FFF2EC"/>
                    <circle cx="35" cy="100" r="12" fill="#FF9900"/>
                    <text x="30" y="105" font-size="8" fill="white">M</text>
                    <text x="55" y="100" font-size="10">Moussa ⭐ 4.7</text>
                    <text x="140" y="100" font-size="10" fill="#F45B1A">1 800 F</text>
                    
                    <rect x="20" y="130" width="160" height="40" rx="8" fill="#FFF2EC"/>
                    <circle cx="35" cy="150" r="12" fill="#1DB954"/>
                    <text x="30" y="155" font-size="8" fill="white">R</text>
                    <text x="55" y="150" font-size="10">Ramatou ⭐ 5.0</text>
                    <text x="140" y="150" font-size="10" fill="#F45B1A">1 800 F</text>
                </svg>
            </div>

            <!-- Slide 4: Paiement -->
            <div class="carousel-slide">
                <svg viewBox="0 0 200 200">
                    <rect x="50" y="30" width="100" height="140" rx="15" fill="#333"/>
                    <rect x="60" y="40" width="80" height="110" rx="8" fill="white"/>
                    <text x="100" y="70" font-size="12" text-anchor="middle" fill="#F45B1A" font-weight="bold">MTN</text>
                    <text x="100" y="85" font-size="10" text-anchor="middle">MoMo</text>
                    <text x="100" y="110" font-size="16" text-anchor="middle" fill="#333" font-weight="bold">1 800 F</text>
                    <rect x="70" y="125" width="60" height="20" rx="10" fill="#F45B1A"/>
                    <text x="100" y="140" font-size="10" text-anchor="middle" fill="white">PAYER</text>
                    <circle cx="100" cy="160" r="15" fill="#1DB954" opacity="0">
                        <animate attributeName="opacity" values="0;1;0" dur="2s" begin="1s" repeatCount="indefinite"/>
                    </circle>
                    <text x="100" y="165" font-size="12" text-anchor="middle" fill="white" opacity="0">
                        <animate attributeName="opacity" values="0;1;0" dur="2s" begin="1s" repeatCount="indefinite"/>
                        ✓
                    </text>
                </svg>
            </div>

            <!-- Slide 5: Suivi GPS -->
            <div class="carousel-slide">
                <svg viewBox="0 0 200 200">
                    <rect width="200" height="200" fill="#FFF2EC" rx="10"/>
                    <path d="M40 20 L40 180 M80 20 L80 180 M120 20 L120 180 M160 20 L160 180 M20 40 L180 40 M20 80 L180 80 M20 120 L180 120 M20 160 L180 160" stroke="#FFD6C0" stroke-width="1" stroke-dasharray="3 3"/>
                    <circle cx="100" cy="100" r="12" fill="#F45B1A">
                        <animate attributeName="r" values="12;18;12" dur="1.5s" repeatCount="indefinite"/>
                    </circle>
                    <text x="95" y="105" font-size="12" fill="white">🛵</text>
                    <path d="M60 60 L100 100 L140 140" stroke="#F45B1A" stroke-width="3" stroke-dasharray="5 5"/>
                    <circle cx="60" cy="60" r="8" fill="#1DB954"/>
                    <text x="55" y="65" font-size="8" fill="white">A</text>
                    <circle cx="140" cy="140" r="8" fill="#F45B1A"/>
                    <text x="135" y="145" font-size="8" fill="white">B</text>
                </svg>
            </div>

            <!-- Slide 6: Confirmation SMS -->
            <div class="carousel-slide">
                <svg viewBox="0 0 200 200">
                    <rect x="30" y="50" width="140" height="100" rx="15" fill="white" stroke="#F45B1A" stroke-width="2"/>
                    <path d="M30 150 L50 130 L70 150" fill="white" stroke="#F45B1A" stroke-width="2"/>
                    <text x="50" y="85" font-size="10" fill="#333">SwiftDrop</text>
                    <text x="50" y="105" font-size="10" fill="#333">Votre code :</text>
                    <text x="100" y="130" font-size="24" fill="#F45B1A" font-weight="bold" text-anchor="middle">
                        <animate attributeName="opacity" values="1;0.5;1" dur="1.5s" repeatCount="indefinite"/>
                        1234
                    </text>
                    <circle cx="50" cy="170" r="8" fill="#333"/>
                </svg>
            </div>

            <!-- Slide 7: Livraison terminée -->
            <div class="carousel-slide">
                <svg viewBox="0 0 200 200">
                    <circle cx="100" cy="100" r="60" fill="#1DB954" opacity="0.2"/>
                    <path d="M70 100 L90 120 L130 80" stroke="#1DB954" stroke-width="8" fill="none" stroke-linecap="round">
                        <animate attributeName="stroke-dashoffset" values="100;0" dur="1.5s" fill="freeze"/>
                    </path>
                    <text x="100" y="160" font-size="16" text-anchor="middle" fill="#333" font-weight="bold">Livré !</text>
                    <circle cx="50" cy="50" r="4" fill="#F45B1A">
                        <animate attributeName="cy" values="50;180" dur="3s" repeatCount="indefinite"/>
                    </circle>
                    <circle cx="150" cy="30" r="4" fill="#1DB954">
                        <animate attributeName="cy" values="30;160" dur="2.5s" repeatCount="indefinite"/>
                    </circle>
                </svg>
            </div>
        </div>
    </div>

    <div class="carousel-indicators" id="indicators">
        <div class="indicator active" onclick="goToSlide(0)"></div>
        <div class="indicator" onclick="goToSlide(1)"></div>
        <div class="indicator" onclick="goToSlide(2)"></div>
        <div class="indicator" onclick="goToSlide(3)"></div>
        <div class="indicator" onclick="goToSlide(4)"></div>
        <div class="indicator" onclick="goToSlide(5)"></div>
        <div class="indicator" onclick="goToSlide(6)"></div>
    </div>

    <div class="slide-caption" id="caption">
        🛵 Étape 1 : Un livreur récupère votre colis
    </div>

    <div class="carousel-controls">
        <button class="control-btn" onclick="prevSlide()">←</button>
        <button class="control-btn" onclick="nextSlide()">→</button>
    </div>
</div>

<script>
let currentSlide = 0;
const slides = document.querySelectorAll('.carousel-slide');
const totalSlides = slides.length;
const carouselImages = document.getElementById('carouselImages');
const indicators = document.querySelectorAll('.indicator');
const caption = document.getElementById('caption');

const captions = [
    "🛵 Étape 1 : Un livreur récupère votre colis",
    "📝 Étape 2 : Vous créez votre demande de livraison",
    "👥 Étape 3 : Vous choisissez votre livreur préféré",
    "💰 Étape 4 : Paiement sécurisé via Mobile Money",
    "📍 Étape 5 : Suivez votre colis en temps réel",
    "📱 Étape 6 : Le destinataire reçoit son code SMS",
    "✅ Étape 7 : Livraison confirmée et terminée !"
];

function updateSlide() {
    carouselImages.style.transform = `translateX(-${currentSlide * 100}%)`;
    
    indicators.forEach((indicator, index) => {
        if (index === currentSlide) {
            indicator.classList.add('active');
        } else {
            indicator.classList.remove('active');
        }
    });
    
    caption.textContent = captions[currentSlide];
}

function nextSlide() {
    currentSlide = (currentSlide + 1) % totalSlides;
    updateSlide();
}

function prevSlide() {
    currentSlide = (currentSlide - 1 + totalSlides) % totalSlides;
    updateSlide();
}

function goToSlide(index) {
    currentSlide = index;
    updateSlide();
}

// Défilement automatique toutes les 5 secondes
setInterval(nextSlide, 5000);

// Initialisation
updateSlide();
</script>