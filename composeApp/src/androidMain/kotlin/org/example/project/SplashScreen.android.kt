package org.example.project

import androidx.compose.animation.*
import androidx.compose.animation.core.*
import androidx.compose.foundation.Canvas
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.material3.Text
import androidx.compose.runtime.*
import androidx.compose.runtime.getValue
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.blur
import androidx.compose.ui.draw.clip
import androidx.compose.ui.draw.rotate
import androidx.compose.ui.draw.scale
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.Shadow
import androidx.compose.ui.graphics.drawscope.Stroke
import androidx.compose.ui.graphics.graphicsLayer
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.text.TextStyle
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import kotlinx.coroutines.delay

@Composable
actual fun SplashScreen(onSplashFinished: () -> Unit) {
    var visible by remember { mutableStateOf(false) }
    val soundPlayer1 = rememberSoundPlayer("splash_sound1")
    val soundPlayer2 = rememberSoundPlayer("energym")
    val infiniteTransition = rememberInfiniteTransition(label = "infinite")

    // Animación de escala para el logo y el resplandor
    val scale by infiniteTransition.animateFloat(
        initialValue = 1f,
        targetValue = 1.15f,
        animationSpec = infiniteRepeatable(
            animation = tween(2000, easing = FastOutSlowInEasing),
            repeatMode = RepeatMode.Reverse
        ), label = "scale"
    )

    // Rotaciones encontradas para los anillos
    val rotationFast by infiniteTransition.animateFloat(
        initialValue = 0f,
        targetValue = 360f,
        animationSpec = infiniteRepeatable(
            animation = tween(3000, easing = LinearEasing),
            repeatMode = RepeatMode.Restart
        ), label = "rotFast"
    )

    val rotationSlow by infiniteTransition.animateFloat(
        initialValue = 360f,
        targetValue = 0f,
        animationSpec = infiniteRepeatable(
            animation = tween(12000, easing = LinearEasing),
            repeatMode = RepeatMode.Restart
        ), label = "rotSlow"
    )

    // Opacidad de partículas
    val particleAlpha by infiniteTransition.animateFloat(
        initialValue = 0.2f,
        targetValue = 0.8f,
        animationSpec = infiniteRepeatable(
            animation = tween(1000, easing = LinearEasing),
            repeatMode = RepeatMode.Reverse
        ), label = "particleAlpha"
    )

    LaunchedEffect(Unit) {
        delay(300)
        visible = true
        soundPlayer1.play()
        soundPlayer2.play()
        delay(3000L) // Reducido a 3 segundos en total
        onSplashFinished()
    }

    Box(
        modifier = Modifier
            .fillMaxSize()
            .background(
                brush = Brush.verticalGradient(
                    colors = listOf(Color(0xFF0D001F), Color.Black, Color(0xFF1A0033))
                )
            )
    ) {
        // --- PARTÍCULAS DE FONDO ---
        Box(modifier = Modifier.fillMaxSize()) {
            repeat(15) { i ->
                val startX = remember { (0..1000).random().toFloat() }
                val startY = remember { (0..2000).random().toFloat() }
                val size = remember { (2..6).random().dp }
                
                Box(
                    modifier = Modifier
                        .offset(x = (startX / 10).dp, y = (startY / 10).dp)
                        .size(size)
                        .graphicsLayer { alpha = particleAlpha * (if(i % 2 == 0) 1f else 0.5f) }
                        .background(Color(0xFFB39DDB), CircleShape)
                        .blur(1.dp)
                )
            }
        }

        // --- TEXTO SUPERIOR ---
        Box(
            modifier = Modifier
                .fillMaxWidth()
                .padding(top = 80.dp),
            contentAlignment = Alignment.Center
        ) {
            AnimatedVisibility(
                visible = visible,
                enter = fadeIn(tween(1000)) + expandHorizontally(expandFrom = Alignment.CenterHorizontally)
            ) {
                Text(
                    "ENERGYM",
                    color = Color.White,
                    fontSize = 56.sp,
                    fontWeight = FontWeight.Black,
                    letterSpacing = 14.sp,
                    style = TextStyle(
                        shadow = Shadow(
                            color = Color(0xFF7C4DFF),
                            offset = Offset(0f, 0f),
                            blurRadius = 40f
                        )
                    )
                )
            }
        }

        // --- NÚCLEO CENTRAL ---
        Box(
            modifier = Modifier.fillMaxSize(),
            contentAlignment = Alignment.Center
        ) {
            // Aura de energía pulsante
            Box(
                modifier = Modifier
                    .size(260.dp)
                    .graphicsLayer {
                        scaleX = scale * 1.6f
                        scaleY = scale * 1.6f
                    }
                    .background(
                        brush = Brush.radialGradient(
                            colors = listOf(Color(0xFFB39DDB).copy(alpha = 0.2f), Color.Transparent)
                        ),
                        shape = CircleShape
                    )
                    .blur(40.dp)
            )

            // Anillos de Energía Mejorados
            Box(modifier = Modifier.size(320.dp), contentAlignment = Alignment.Center) {
                // Anillo 1: Líneas de "Carga" eléctricas
                Canvas(modifier = Modifier.fillMaxSize().rotate(rotationFast)) {
                    val dashWidth = 80f
                    val gapWidth = 40f
                    drawCircle(
                        brush = Brush.sweepGradient(
                            colors = listOf(Color(0xFFB39DDB), Color(0xFF7C4DFF), Color.White, Color(0xFFB39DDB))
                        ),
                        radius = size.minDimension / 2,
                        style = Stroke(
                            width = 4.dp.toPx(),
                            pathEffect = androidx.compose.ui.graphics.PathEffect.dashPathEffect(
                                floatArrayOf(dashWidth, gapWidth, dashWidth * 0.5f, gapWidth), 0f
                            )
                        )
                    )
                }
                
                // Anillo 2: Aura de puntos orbitales
                Canvas(modifier = Modifier.fillMaxSize(0.85f).rotate(rotationSlow)) {
                    val radius = size.minDimension / 2
                    val dotCount = 12
                    for (i in 0 until dotCount) {
                        val angle = (i * (360f / dotCount)) * (kotlin.math.PI / 180f)
                        val x = (radius * kotlin.math.cos(angle)).toFloat() + size.width / 2
                        val y = (radius * kotlin.math.sin(angle)).toFloat() + size.height / 2
                        drawCircle(
                            color = if (i % 3 == 0) Color.White else Color(0xFFB39DDB).copy(alpha = 0.5f),
                            radius = if (i % 3 == 0) 3.dp.toPx() else 1.5.dp.toPx(),
                            center = Offset(x, y)
                        )
                    }
                }

                // Anillo 3: Bits de energía en contra-rotación
                Canvas(modifier = Modifier.fillMaxSize(0.70f).rotate(-rotationFast * 1.2f)) {
                    drawCircle(
                        color = Color(0xFF7C4DFF),
                        radius = size.minDimension / 2,
                        style = Stroke(
                            width = 6.dp.toPx(),
                            pathEffect = androidx.compose.ui.graphics.PathEffect.dashPathEffect(floatArrayOf(10f, 100f), 0f)
                        )
                    )
                }
            }

            // Logo Principal con entrada de impacto
            AnimatedVisibility(
                visible = visible,
                enter = scaleIn(tween(1200, easing = FastOutSlowInEasing)) + fadeIn(tween(800))
            ) {
                Box(contentAlignment = Alignment.Center) {
                    // Círculo de luz detrás del logo
                    Box(
                        modifier = Modifier
                            .size(165.dp)
                            .background(Color.White.copy(alpha = 0.05f), CircleShape)
                            .border(1.dp, Color.White.copy(alpha = 0.2f), CircleShape)
                    )
                    
                    Image(
                        painter = painterResource(R.drawable.logo),
                        contentDescription = "Logo",
                        modifier = Modifier
                            .size(175.dp)
                            .scale(scale)
                            .clip(CircleShape)
                            .border(3.dp, Brush.linearGradient(listOf(Color.White, Color(0xFFB39DDB), Color(0xFF7C4DFF))), CircleShape)
                    )
                }
            }
        }

        // --- DETALLE INFERIOR ---
        Box(
            modifier = Modifier
                .fillMaxSize()
                .padding(bottom = 60.dp),
            contentAlignment = Alignment.BottomCenter
        ) {
            Column(horizontalAlignment = Alignment.CenterHorizontally) {
                AnimatedVisibility(
                    visible = visible,
                    enter = fadeIn(tween(1500, delayMillis = 1500))
                ) {
                    Text(
                        "TU TRANSFORMACIÓN COMIENZA AQUÍ",
                        color = Color.White.copy(alpha = 0.7f),
                        fontSize = 13.sp,
                        fontWeight = FontWeight.Bold,
                        letterSpacing = 4.sp
                    )
                }
                Spacer(modifier = Modifier.height(8.dp))
                AnimatedVisibility(
                    visible = visible,
                    enter = fadeIn(tween(1500, delayMillis = 2000))
                ) {
                    Box(
                        modifier = Modifier
                            .width(40.dp)
                            .height(2.dp)
                            .background(Color(0xFFB39DDB))
                    )
                }
            }
        }
    }
}

// --- FIN DE SPLASH SCREEN ---