G20 ; Set machine units
G90 ; Absolute positioning mode
; HRC Plasma Cutter Program
G21 ; Metric units
G17 ; XY plane
G54 ; Work coordinate system
G90 ; Absolute positioning
M03 ; Torch on
F1200 ; Default feed rate
; Job exported: 29/04/2026, 09:21:14
; Pipe diameter: 5 inch
; Pipe length: 133 inch
; Material thickness: undefined inch
; Number of shapes: 5
;
; Shape 1: hole at position 32inch
G0 Z3.0 ; Pierce height
G4 P0.5 ; Pierce delay
M03 ; Torch on
G0 X32.0000 Y0.0000
G0 X32.5000
G1 X32.5000 A7.8540 F1200
G1 X32.0000 F1200
M05 ; Torch off
G0 Z15.0 ; Retract to safe height

; Shape 2: notch at position 36inch
G0 Z3.0 ; Pierce height
G4 P0.5 ; Pierce delay
M03 ; Torch on
G0 X36.0000 Y0.0000
G0 X35.0000
G1 A7.8540 F1200
G1 X37.0000 F1200
G1 A0 F1200
G1 X35.0000 F1200
M05 ; Torch off
G0 Z15.0 ; Retract to safe height

; Shape 3: slot at position 55inch
G0 Z3.0 ; Pierce height
G4 P0.5 ; Pierce delay
M03 ; Torch on
G0 X55.0000 Y0.0000
G0 X54.0000
G1 A1.0000 F1200
G1 X56.0000 F1200
G1 A0 F1200
G1 X54.0000 F1200
M05 ; Torch off
G0 Z15.0 ; Retract to safe height

; Shape 4: cutoff at position 100inch
G0 Z3.0 ; Pierce height
G4 P0.5 ; Pierce delay
M03 ; Torch on
G0 X100.0000 Y0.0000
G1 A15.7080 F1200
M05 ; Torch off
G0 Z15.0 ; Retract to safe height

; Shape 5: custom at position 68inch
G0 Z3.0 ; Pierce height
G4 P0.5 ; Pierce delay
M03 ; Torch on
G0 X68.0000 Y0.0000
G1 X67.6751 A0.6584 F1200
G1 X66.9485 A0.7639 F1200
G1 X67.4743 A1.2764 F1200
G1 X67.3502 A2.0000 F1200
G1 X68.0000 A1.6584 F1200
G1 X68.6498 A2.0000 F1200
G1 X68.5257 A1.2764 F1200
G1 X69.0515 A0.7639 F1200
G1 X68.3249 A0.6584 F1200
G1 X68.0000 A0.0000 F1200
M05 ; Torch off
G0 Z15.0 ; Retract to safe height


M05 ; Torch off
G00 Z15.0 ; Safe height
G00 X0 Y0 ; Home position
M30 ; End program
