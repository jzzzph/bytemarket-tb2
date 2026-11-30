#!/bin/bash
# Datos de usuario de la plantilla de lanzamiento (versión 3).
# Cada VM nueva que crea el Auto Scaling descarga la última versión del repositorio
# y la aplica al arrancar. Si GitHub no responde, la VM sigue con la versión de su AMI.
cd /home/ubuntu/bytemarket-tb2 && sudo -u ubuntu git pull --ff-only && bash actualizar-servidor.sh > /var/log/bytemarket-actualizacion.log 2>&1
