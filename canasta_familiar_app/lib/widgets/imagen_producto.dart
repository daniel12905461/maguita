import 'package:flutter/material.dart';

import '../config/app_config.dart';
import '../models/producto.dart';

class ImagenProducto extends StatelessWidget {
  const ImagenProducto({
    super.key,
    required this.producto,
    this.iconSize = 40,
  });

  final Producto producto;
  final double iconSize;

  @override
  Widget build(BuildContext context) {
    final ruta = producto.imagenUrl;
    if (ruta == null || ruta.isEmpty) {
      return Center(child: Icon(Icons.image_outlined, size: iconSize));
    }

    return Image.network(
      AppConfig.urlAbsoluta(ruta),
      fit: BoxFit.cover,
      errorBuilder: (_, _, _) =>
          Center(child: Icon(Icons.broken_image_outlined, size: iconSize)),
    );
  }
}
