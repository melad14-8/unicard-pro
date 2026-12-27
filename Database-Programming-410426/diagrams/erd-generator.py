# UniCard Pro – Chen ER diagram (pinned layout, angles chosen by hand so no line crosses)
import math
E = {  # entity: (x, y, [(attr, kind, angle, radius)])   kind: k=key, d=derived, c=composite, n=normal
 'USER': (17, 15, [('User_id','k',155,3.0),('Full_name','n',180,3.6),('Email','n',205,3.0),('Phone','n',228,3.7),
                   ('Password_hash','n',25,3.3),('Role','n',0,3.7),('Status','n',-25,3.0),('Preferred_lang','n',-50,3.9)]),
 'STUDENT': (6, 9.5, [('Student_number','n',140,3.6),('Major','n',165,3.3),('Membership_no','n',190,3.8),('Photo','n',215,3.2),
                    ('Face_descriptor','n',240,4.0),('Status','n',-28,3.4),('Joined_at','n',-55,3.6),
                    ('Points','d',58,3.3),('Level','d',35,3.9)]),
 'OWNER': (25.5, 9.5, []),
 'UNIVERSITY': (6, 19.5, [('University_id','k',160,3.2),('Name_ar','n',120,2.6),('Name_en','n',60,2.6),('City','n',20,3.0)]),
 'AUDIT_LOG': (17, 22, [('Log_id','k',180,3.6),('Action','n',145,3.2),('Table_name','n',110,2.7),('Record_id','n',70,2.7),('Details','n',35,3.2),('Created_at','n',0,3.6)]),
 'CATEGORY': (36, 19.5, [('Category_id','k',160,3.2),('Name_ar','n',120,2.6),('Name_en','n',60,2.6),('Icon','n',20,3.0)]),
 'BUSINESS': (36, 9.5, [('Business_id','k',62,3.0),('Name','n',36,3.4),('Description','n',-20,3.9),('Phone','n',-44,3.4),('Status','n',-67,3.0),
                      ('Location','c',10,3.9)]),
 'OFFER': (36, 0, [('Offer_id','k',72,2.8),('Title_ar','n',48,3.4),('Title_en','n',24,3.7),('Description','n',0,3.9),('Discount_percent','n',-24,3.9),
                    ('Points','n',-48,3.5),('Start_date','n',-72,3.2),('End_date','n',-100,3.0),('Max_uses','n',-128,3.3),('Status','n',-155,3.6)]),
 'REDEMPTION': (6, 0, [('Redemption_id','k',140,3.4),('Redeemed_at','n',170,3.8),('Points_earned','n',200,3.8),('Verify_method','n',222,3.6),('Face_distance','n',275,2.7)]),
}
SUB = {'Location': [('City', 6.3, 1.0), ('Address', 6.6, -0.6)]}  # composite children: (name, dx, dy) relative to entity
R = {  # rel: (x, y, [(entity, card, total)])
 'STUDIES_AT': (6, 14.5, [('STUDENT','N',1),('UNIVERSITY','1',0)]),
 'PERFORMS':   (17, 18.6, [('USER','1',0),('AUDIT_LOG','N',0)]),
 'OWNS':       (30.8, 9.5, [('OWNER','1',1),('BUSINESS','N',1)]),
 'BELONGS_TO': (36, 14.5, [('BUSINESS','N',1),('CATEGORY','1',0)]),
 'PUBLISHES':  (36, 4.75, [('BUSINESS','1',0),('OFFER','N',1)]),
 'MAKES':      (6, 4.75, [('STUDENT','1',0),('REDEMPTION','N',1)]),
 'FOR':        (21, 0, [('OFFER','1',0),('REDEMPTION','N',1)]),
}
P = lambda x, y: f'pos="{x:.2f},{y:.2f}!"'
o = ['graph G { graph [bgcolor=white, pad=0.6, splines=false, outputorder=edgesfirst, fontname="Liberation Sans Bold", label="UniCard Pro – ER Diagram (Chen notation)", labelloc=t, fontsize=44];',
     'node [fontname="Liberation Sans", fontsize=19, color=black, penwidth=1.5, pin=true, style=filled, fillcolor=white]; edge [color=black, penwidth=1.4, fontname="Liberation Sans Bold", fontsize=24];']
i = 0
for e, (x, y, attrs) in E.items():
    o.append(f'"{e}" [shape=box, width=2.9, height=0.85, fillcolor="#DDE7E0", fontname="Liberation Sans Bold", fontsize=21, {P(x, y)}];')
    for a, kind, ang, r in attrs:
        i += 1; n = f'a{i}'
        ax, ay = x + r * math.cos(math.radians(ang)) * 1.15, y + r * math.sin(math.radians(ang)) * 0.62
        lab = {'k': f'label=<<U>{a}</U>>', 'd': f'label="{a}", style="dashed,filled"', 'c': f'label="{a}"', 'n': f'label="{a}"'}[kind]
        o.append(f'{n} [shape=ellipse, {lab}, fontsize=18, margin="0.06,0.03", {P(ax, ay)}]; "{e}" -- {n};')
        for sub, dx, dy in SUB.get(a, []):
            i += 1; m = f'a{i}'
            o.append(f'{m} [shape=ellipse, label="{sub}", fontsize=18, margin="0.06,0.03", {P(x + dx, y + dy)}]; {n} -- {m};')
for r, (x, y, parts) in R.items():
    o.append(f'"{r}" [shape=diamond, fontsize=15, fontname="Liberation Sans Bold", width=2.6, height=1.05, fillcolor="#FBEFD9", {P(x, y)}];')
    for ent, card, tot in parts:
        col = 'black:invis:black' if tot else 'black'
        o.append(f'"{r}" -- "{ent}" [color="{col}", headlabel="{card}", labeldistance=2.2, labelangle=25];')
# Specialization: USER → d → STUDENT / OWNER  (disjoint, partial: admin belongs to neither)
o.append(f'isa [shape=circle, label="d", width=0.62, fixedsize=true, fontsize=22, fontname="Liberation Sans Bold", {P(17, 12.2)}];')
o.append('"USER" -- isa [xlabel="Role", fontsize=17]; isa -- "STUDENT" [label="⊂", fontsize=26]; isa -- "OWNER" [label="⊂", fontsize=26];')
o.append(f'legend [shape=plaintext, style="", {P(21, -4.6)}, fontsize=17, label=<<TABLE BORDER="1" CELLBORDER="0" CELLPADDING="6" BGCOLOR="#F7F9F7">'
         '<TR><TD ALIGN="LEFT"><B>Legend</B></TD></TR>'
         '<TR><TD ALIGN="LEFT">Rectangle = Entity   ·   Diamond = Relationship   ·   Oval = Attribute</TD></TR>'
         '<TR><TD ALIGN="LEFT"><U>Underlined</U> = Primary key   ·   Dashed oval = Derived (calculated by a function)</TD></TR>'
         '<TR><TD ALIGN="LEFT">Oval with ovals = Composite attribute   ·   Double line = Total participation</TD></TR>'
         '<TR><TD ALIGN="LEFT">1 / N = Cardinality ratio   ·   d = Disjoint specialization of USER (by Role); admin is a USER only</TD></TR>'
         '</TABLE>>];')
o.append('}')
open('erd.dot', 'w').write('\n'.join(o))
