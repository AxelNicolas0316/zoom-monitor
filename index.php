<?php
// index.php
require_once __DIR__ . '/includes/layout.php';
requireLogin();

$mainVersion = file_exists(__DIR__ . '/assets/js/main.js') ? filemtime(__DIR__ . '/assets/js/main.js') : time();

renderPageStart('TESA Zoom Monitor - Dashboard', 'dashboard');
?>
    <div class="brand-banner animate-dramatic">
        <div class="brand-inner">
            <div class="brand-title text-shimmer">INSTITUTO TECNOLÓGICO SAN ANTONIO</div>
            <div class="brand-subtitle text-gradient">TESA</div>
            <div class="brand-divider"></div>
        </div>
    </div>

    <main class="container">
        <!-- Dashboard de Dominios -->
        <div id="dashboard-stats" class="dashboard-stats">
            <div class="stat-card-modern card-3d hover-lift-3d" onclick="filterByDomain('tesa.edu.ec')" style="cursor: pointer;">
                <div class="stat-icon tesa-blue">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Docentes TESA</div>
                    <div id="stat-tesa" class="stat-number glow-shadow">0</div>
                    <div class="stat-sub">@tesa.edu.ec</div>
                </div>
            </div>
            
            <div class="stat-card-modern card-3d hover-lift-3d">
                <div class="stat-icon zoom-green">
                    <i class="fas fa-video"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Clases en Vivo</div>
                    <div id="stat-live" class="stat-number glow-shadow">0</div>
                    <div class="stat-sub">Reuniones activas</div>
                </div>
            </div>
        </div>

        <div class="search-section animate-slide-left">
            <div class="search-card glass-card hover-glow-intense">
                <div class="search-header">
                    <h2 style="margin: 0; font-size: 1.4rem; color: var(--primary); display: flex; align-items: center; gap: 0.5rem;">
                        🔍 Buscador de Profesores
                    </h2>
                    <p style="margin: 0.5rem 0 0; color: var(--gray); font-size: 0.9rem;">
                        Ingresa el nombre o correo del profesor para ver sus reuniones de Zoom.
                    </p>
                </div>
                <div class="search-input-group" style="display: flex; gap: 1rem; align-items: center; margin-top: 1.5rem;">
                    <input type="text" id="profesor-search" class="search-input" placeholder="Ej: Anabel Paredes o aparedes@itsa.edu.ec" style="flex: 1; padding: 0.8rem 1.5rem;">
                    <button id="btn-buscar" class="btn-super-premium btn-ripple" style="white-space: nowrap;">
                        🚀 Buscar Ahora
                    </button>
                </div>
            </div>
        </div>

        <!-- Results Section -->
        <section id="results-section" class="results-card glass-card" style="display: none; margin-top: 2rem; animation: zoomInBounce 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);">
            <div class="results-header" style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <div style="display: flex; align-items: center; gap: 0.5rem; font-weight: 700; color: var(--primary-dark);">
                        📊 Resultados
                    </div>
                    <div id="result-count" style="font-size: 0.85rem; color: #64748b; margin-top: 0.25rem;">0 resultados</div>
                </div>
                <button onclick="volverAlDashboard()" class="btn-action hover-lift-3d" style="background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; transition: all 0.3s;">
                    <i class="fas fa-arrow-left"></i> Volver al Dashboard
                </button>
            </div>
            <div class="table-responsive">
                <table class="table-super-premium">
                    <thead>
                        <tr>
                            <th style="width: 80px; text-align: center;">AVATAR</th>
                            <th>NOMBRE DEL PROFESOR</th>
                            <th>CORREO ELECTRÓNICO</th>
                            <th style="text-align: center;">ESTADO</th>
                            <th style="text-align: center;">ZONA HORARIA</th>
                            <th style="text-align: center;">ACCIÓN</th>
                        </tr>
                    </thead>
                    <tbody id="profesores-container">
                        <tr>
                            <td colspan="6" style="text-align:center; padding: 5rem; color: #94a3b8;">
                                Ingrese un nombre para buscar profesores
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <!-- Pantalla de Carga Profesional (Diferente a Jeremy) -->
    <div id="premium-loader" class="premium-loader" style="background: rgba(15, 23, 42, 0.95); backdrop-filter: blur(20px);">
        <div class="loader-super-premium"></div>
        <div class="loader-status text-glow" style="margin-top: 2rem; font-size: 1.2rem; font-weight: 700; color: white;">Analizando Métricas de Zoom...</div>
        <div class="loader-bar-container" style="width: 300px; height: 6px; background: rgba(255,255,255,0.1); border-radius: 10px; margin: 1.5rem auto; overflow: hidden;">
            <div id="loader-fill" class="loader-bar-fill" style="height: 100%; background: linear-gradient(90deg, #7b2cbf, #3b82f6, #ec4899); width: 0%; transition: width 0.3s; box-shadow: 0 0 20px rgba(123, 44, 191, 0.6);"></div>
        </div>
        <div class="loader-timer" style="color: rgba(255,255,255,0.8); font-size: 0.9rem;">Procesando: <span id="timer" style="font-weight: 700; color: #3b82f6;">0s</span></div>
    </div>

    <!-- Modal para ver reuniones -->
    <div id="modal" class="modal modal-backdrop-super">
        <div class="modal-content modal-super-premium glass-card-dark">
            <div id="modal-body"></div>
        </div>
    </div>

    <!-- Modal para ver participantes -->
    <div id="modal-participantes" class="modal modal-backdrop-super" style="z-index: 3000;">
        <div class="modal-content modal-super-premium glass-card-dark" style="max-width: 1200px; height: 90vh; max-height: 90vh;">
            <div class="modal-header-prof" style="padding: 2rem; background: linear-gradient(135deg, #7b2cbf 0%, #5a189a 100%); display: flex; justify-content: space-between; align-items: center; box-shadow: 0 10px 40px rgba(123, 44, 191, 0.4);">
                <div>
                    <h3 style="margin:0; font-size: 1.8rem; font-weight: 900; color: white; text-shadow: 0 2px 10px rgba(0,0,0,0.3);">👥 Lista de Asistencia</h3>
                    <p id="meeting-topic-title" style="margin: 0.5rem 0 0; font-size: 1.1rem; opacity: 0.9; font-weight: 500; color: rgba(255,255,255,0.9);"></p>
                </div>
                <span class="modal-close" onclick="cerrarModalParticipantes()" style="position: static; background: rgba(255,255,255,0.2); width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; border-radius: 10px; cursor: pointer; transition: all 0.3s;" onmouseover="this.style.background='rgba(255,255,255,0.3)'; this.style.transform='scale(1.1) rotate(90deg)'" onmouseout="this.style.background='rgba(255,255,255,0.2)'; this.style.transform='scale(1) rotate(0deg)'">&times;</span>
            </div>
            <div class="modal-body-prof" style="padding: 2rem 4rem; background: rgba(255,255,255,0.95);">
                <div id="participantes-content" class="table-responsive" style="max-height: none;"></div>
                <div style="margin-top: 2rem; text-align: center; border-top: 1px solid #e2e8f0; padding-top: 1.5rem;">
                    <button class="btn-super-premium btn-ripple" onclick="cerrarModalParticipantes()" style="padding: 0.8rem 3rem;">Regresar</button>
                </div>
            </div>
        </div>
    </div>

<?php renderPageEnd(["assets/js/main.js?v={$mainVersion}"]); ?>
