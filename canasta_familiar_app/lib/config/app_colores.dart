import 'package:flutter/material.dart';

/// Configuración central de colores de la app.
///
/// Modifica estos valores para cambiar la apariencia en todo el proyecto.
class AppColores {
  const AppColores._();

  // Principales
  static const Color naranja = Color(0xFFD4551B); // terracota / ladrillo
  static const Color crema = Color(0xFFF7EBC6); // crema claro / marfil

  // Secundarios
  static const Color vino = Color(0xFF8E1928); // rojo vino / guindo
  static const Color azul = Color(0xFF295F8A); // azul acero / petróleo
  static const Color mostaza = Color(0xFFEBB018); // amarillo mostaza / dorado

  // Roles semánticos
  static const Color primario = naranja;
  static const Color secundario = azul;
  static const Color acento = mostaza;
  static const Color fondo = Colors.white;
  static const Color superficie = Colors.white;
  static const Color texto = Color(0xFF2F1B14);
  static const Color textoSuave = Color(0xFF6B4C3A);
  static const Color error = vino;

  static ThemeData get tema {
    const esquema = ColorScheme(
      brightness: Brightness.light,
      primary: primario,
      onPrimary: Colors.white,
      secondary: secundario,
      onSecondary: Colors.white,
      tertiary: acento,
      onTertiary: Color(0xFF3A2A00),
      error: error,
      onError: Colors.white,
      surface: superficie,
      onSurface: texto,
    );

    return ThemeData(
      useMaterial3: true,
      colorScheme: esquema,
      scaffoldBackgroundColor: fondo,
      appBarTheme: const AppBarTheme(
        backgroundColor: fondo,
        foregroundColor: texto,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
      ),
      cardColor: superficie,
      navigationBarTheme: NavigationBarThemeData(
        backgroundColor: superficie,
        indicatorColor: primario.withValues(alpha: 0.18),
        iconTheme: WidgetStateProperty.resolveWith((states) {
          if (states.contains(WidgetState.selected)) {
            return const IconThemeData(color: primario);
          }
          return const IconThemeData(color: textoSuave);
        }),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: primario,
          foregroundColor: Colors.white,
        ),
      ),
      floatingActionButtonTheme: const FloatingActionButtonThemeData(
        backgroundColor: primario,
        foregroundColor: Colors.white,
      ),
      chipTheme: ChipThemeData(
        backgroundColor: superficie,
        selectedColor: primario.withValues(alpha: 0.16),
        side: const BorderSide(color: Color(0xFFD9C89A)),
        labelStyle: const TextStyle(color: texto),
      ),
    );
  }
}
