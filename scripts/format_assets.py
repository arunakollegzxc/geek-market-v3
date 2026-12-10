"""Expand compact CSS/Blade source for easier reading during the defense."""
from pathlib import Path
import re
root = Path(__file__).resolve().parents[1]
css = root / 'public/css/admin.css'
source = css.read_text(encoding='utf-8').replace("@import url('data:text/css,');\n", '')
lines, buf, depth, quote = [], '', 0, None
for char in source:
    if quote:
        buf += char
        if char == quote: quote = None
        continue
    if char in "\"'": quote = char; buf += char; continue
    if char == '{':
        lines.append('    '*depth + buf.strip() + ' {'); buf = ''; depth += 1
    elif char == '}':
        if buf.strip(): lines.append('    '*depth + buf.strip() + ';')
        depth -= 1; lines.append('    '*depth + '}'); buf = ''
    elif char == ';':
        if buf.strip(): lines.append('    '*depth + buf.strip() + ';')
        buf = ''
    else: buf += char
css.write_text('\n'.join(lines)+'\n', encoding='utf-8')
for path in (root/'resources/views').rglob('*.blade.php'):
    if path.name == 'welcome.blade.php': continue
    text = path.read_text(encoding='utf-8')
    text = text.replace("{{ ['moderation' => '◷', 'published' => '✓', 'declined' => '×'][$status->value] }}", '{{ $status->icon() }}')
    text = text.replace("{{ ['top'=>'↑','urgent'=>'ϟ','badge'=>'◆'][$type->value] }}", '{{ $type->icon() }}')
    text = text.replace('service-icon {{ $type->value }}', 'service-icon service-{{ $type->value }}')
    text = text.replace('badge {{ $service->type->value }}', 'badge service-{{ $service->type->value }}')
    text = re.sub(r'>(?=<)', '>\n', text)
    text = re.sub(r'(?=<\/?(?:section|div|table|thead|tbody|tr|form|aside|dl|nav|header|main|footer|fieldset)\b)', '\n', text)
    text = re.sub(r'(@(?:endif|endforeach|endforelse|else|empty)\b)', r'\n\1\n', text)
    text = re.sub(r'\n[ \t]*\n+', '\n', text)
    path.write_text(text.strip()+'\n', encoding='utf-8')
# Distinguish the generic badge utility from the service code 'badge'.
css_text = css.read_text(encoding='utf-8')
css_text = css_text.replace('.top {', '.badge.service-top, .service-icon.service-top {')
css_text = css_text.replace('.urgent {', '.badge.service-urgent, .service-icon.service-urgent {')
css_text = css_text.replace('.badge.badge,.service-icon.badge {', '.badge.service-badge, .service-icon.service-badge {')
css.write_text(css_text, encoding='utf-8')
