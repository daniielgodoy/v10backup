import matplotlib.pyplot as plt
import matplotlib.patches as patches
import matplotlib.lines as mlines
import numpy as np

# Configuração da Plotagem
fig, ax = plt.subplots(figsize=(16, 8))
ax.set_aspect('equal')
ax.axis('off')

# Definindo Coordenadas (em cm)
# Ponto de partida (0,0) é o canto inferior esquerdo da parede de 1083
x_start = 0
y_start = 0

# 1. Parede Inferior (1083 cm)
p1 = (x_start, y_start)
p2 = (x_start + 1083, y_start)

# 2. Parede Inclinada (485 cm de comprimento) e Parede Direita Vertical (289 cm)
# Precisamos fechar o loop com a parede superior.
# Sabemos que a parede esquerda tem 330.
# A parede superior tem um degrau: sobe 115, depois corre para a direita.
# Altura da parede superior principal = 330 (esquerda) + 115 (dente) = 445 cm (Y global)
# A parede direita vertical tem 289 cm e desce a partir do teto (Y=445).
# Ponto superior direito = (X_max, 445)
# Ponto inferior da parede direita = (X_max, 445 - 289) = (X_max, 156)
# Agora calculamos X_max sabendo que a distância de p2(1083, 0) até (X_max, 156) é 485.
# (X_max - 1083)^2 + (156 - 0)^2 = 485^2
# (X_max - 1083)^2 = 485^2 - 156^2
# X_max - 1083 = sqrt(235225 - 24336) = sqrt(210889) = 459.22
x_max = 1083 + 459.22 # Aprox 1542 cm

p3 = (x_max, 156)
p4 = (x_max, 445)

# 3. Parede Superior (Conexão e Recuo)
# O desenho mostra: Parede Esq (330) -> Horizontal (474) -> Vertical (115) -> Horizontal até o fim
# Caminho reverso do P4 para a esquerda:
p5 = (474, 445) # Final da parede superior longa
p6 = (474, 330) # Baixa 115 cm
p7 = (0, 330)   # Vai para a esquerda 474 cm até a parede esquerda

# Coordenadas do Polígono das Paredes (Linha central)
walls_x = [0, 1083, x_max, x_max, 474, 474, 0, 0]
walls_y = [0, 0, 156, 445, 445, 330, 330, 0]

# Desenhar Paredes (Grossas e Pretas)
ax.plot(walls_x, walls_y, color='black', linewidth=4, solid_capstyle='round')

# Adicionar Cotas (Dimensões)
def add_dimension(p_start, p_end, text, offset=30, color='black'):
    mid_x = (p_start[0] + p_end[0]) / 2
    mid_y = (p_start[1] + p_end[1]) / 2
    
    # Vetor normal para offset
    dx = p_end[0] - p_start[0]
    dy = p_end[1] - p_start[1]
    length = np.sqrt(dx**2 + dy**2)
    nx, ny = -dy/length, dx/length
    
    # Texto e Linha
    ax.annotate(text, xy=(mid_x + nx*offset, mid_y + ny*offset), 
                ha='center', va='center', fontsize=10, fontweight='bold', color=color,
                rotation=np.degrees(np.arctan2(dy, dx)))

add_dimension((0,0), (1083,0), "1083 cm", offset=-40)
add_dimension((1083,0), (x_max, 156), "485 cm", offset=-40)
add_dimension((x_max, 156), (x_max, 445), "289 cm", offset=40)
add_dimension((474, 445), (474, 330), "115", offset=30)
add_dimension((0, 330), (474, 330), "474 cm", offset=-30)
add_dimension((0, 330), (0, 0), "330 cm", offset=-40)

# --- MOBILIÁRIO E LAYOUT INTERNO ---

# 1. Entrada (Na parede de 474cm)
ax.add_patch(patches.Rectangle((180, 325), 120, 10, color='white', zorder=5)) # Abertura Porta
ax.add_patch(patches.Arc((180, 325), 120, 120, theta1=180, theta2=270, color='black', linewidth=1)) # Arco porta
ax.text(240, 360, "ENTRADA", ha='center', fontsize=9, fontweight='bold')

# 2. Balcão Caixa (Próximo à entrada)
# Retângulo L ou simples
box_cashier = patches.Rectangle((50, 180), 120, 60, linewidth=2, edgecolor='black', facecolor='#e0e0e0')
ax.add_patch(box_cashier)
ax.text(110, 210, "CAIXA", ha='center', va='center', fontsize=8)

# 3. Área de Espera (Sofá na parede esquerda inferior)
sofa = patches.Rectangle((20, 20), 80, 200, linewidth=1, edgecolor='black', facecolor='white')
sofa_back = patches.Rectangle((20, 20), 25, 200, color='gray', alpha=0.3)
ax.add_patch(sofa)
ax.add_patch(sofa_back)
ax.text(130, 120, "ESPERA\n(SOFÁ)", ha='center', va='center', fontsize=8)

# 4. Área de Vendas (Prateleiras nas paredes e ilhas centrais)
# Prateleiras Parede Inferior
shelf_bottom = patches.Rectangle((200, 5), 600, 40, facecolor='#d9d9d9', edgecolor='black')
ax.add_patch(shelf_bottom)
ax.text(500, 25, "VITRINES / CAPINHAS", ha='center', va='center', fontsize=8)

# Prateleiras Parede Superior (Parte longa)
shelf_top = patches.Rectangle((500, 400), 500, 40, facecolor='#d9d9d9', edgecolor='black')
ax.add_patch(shelf_top)
ax.text(750, 420, "ACESSÓRIOS / ELETRÔNICOS", ha='center', va='center', fontsize=8)

# Ilha Central
island = patches.Rectangle((450, 180), 300, 80, facecolor='white', edgecolor='black', linestyle='--')
ax.add_patch(island)
ax.text(600, 220, "BALCÃO\nCENTRAL", ha='center', va='center', fontsize=8)

# 5. Área de Manutenção (Balcão Frontal e Área Técnica ao fundo)
# Divisória/Balcão na parte mais larga (direita)
counter_maint = patches.Rectangle((1050, 50), 60, 350, facecolor='#404040', edgecolor='black')
ax.add_patch(counter_maint)

# Área técnica (atrás do balcão)
ax.text(1300, 250, "ÁREA DE\nMANUTENÇÃO", ha='center', va='center', fontsize=12, fontweight='bold')
ax.text(1080, 225, "BALCÃO DE ATENDIMENTO TÉCNICO", ha='center', va='center', rotation=90, color='white', fontsize=9)

# Mesa de trabalho técnica (Backoffice)
desk_tech = patches.Rectangle((1200, 200), 250, 80, facecolor='#e0e0e0', edgecolor='black')
ax.add_patch(desk_tech)
ax.text(1325, 240, "BANCADA", ha='center', va='center', fontsize=7)

# Títulos e Detalhes
plt.title("PLANTA BAIXA TÉCNICA - LAYOUT COMERCIAL", fontsize=16, pad=20)

# Ajuste final e salvamento
plt.tight_layout()
plt.savefig('planta_baixa_tecnica.png', dpi=300, bbox_inches='tight')