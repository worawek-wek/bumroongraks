use strict; use warnings; use List::Util ();
# ---- สี: hex/rgb → HSL → ปรับความเข้มตามกลุ่ม → กลับเป็น hex ----
sub rgb2hsl { my($r,$g,$b)=map{$_/255}@_; my($mx,$mn)=(List::Util::max($r,$g,$b),List::Util::min($r,$g,$b));
  my $l=($mx+$mn)/2; return (0,0,$l) if $mx==$mn; my $d=$mx-$mn; my $s=$l>0.5?$d/(2-$mx-$mn):$d/($mx+$mn);
  my $h= $mx==$r ? ($g-$b)/$d+($g<$b?6:0) : $mx==$g ? ($b-$r)/$d+2 : ($r-$g)/$d+4; return ($h/6,$s,$l); }
sub hue2rgb { my($p,$q,$t)=@_; $t+=1 if $t<0; $t-=1 if $t>1; return $p+($q-$p)*6*$t if $t<1/6; return $q if $t<1/2; return $p+($q-$p)*(2/3-$t)*6 if $t<2/3; return $p; }
sub hsl2rgb { my($h,$s,$l)=@_; return map{int($_*255+0.5)}($l,$l,$l) if $s==0; my $q=$l<0.5?$l*(1+$s):$l+$s-$l*$s; my $p=2*$l-$q;
  return map{ my $v=int($_*255+0.5); $v<0?0:$v>255?255:$v } (hue2rgb($p,$q,$h+1/3),hue2rgb($p,$q,$h),hue2rgb($p,$q,$h-1/3)); }
sub adj { my($r,$g,$b)=@_; my($h,$s,$l)=rgb2hsl($r,$g,$b);
  if ($s < 0.25) {                       # เทา/ตัวอักษร/พื้น/เส้นขอบ
    if    ($l >= 0.99) { }                 # ขาว: คงเดิม
    elsif ($l >= 0.93) { $l -= 0.03 }      # พื้นหลังอ่อน
    elsif ($l >= 0.80) { $l -= 0.07 }      # เส้นขอบ
    elsif ($l >= 0.55) { $l -= 0.20 }      # ข้อความรอง/placeholder
    elsif ($l >= 0.30) { $l -= 0.18 }      # ตัวอักษร/หัวข้อ
  } else {                               # สีหลัก (primary/success/...)
    if    ($l >= 0.97) { $l -= 0.02 }
    elsif ($l >= 0.85) { $l -= 0.05 }      # พื้นป้ายพาสเทล
    elsif ($l >= 0.30) { $l *= 0.88 }      # สีทึบ/ตัวอักษรสี
  }
  $l=0 if $l<0; return hsl2rgb($h,$s,$l); }
sub hexmap { my $x=lc shift; $x=join'',map{$_ x 2}split//,$x if length($x)==3; my @c=map{hex}($x=~/(..)(..)(..)/);
  my @n=adj(@c); return sprintf('#%02x%02x%02x',@n); }
sub conv { my $v=shift; my $o=$v;
  $v =~ s/#([0-9a-fA-F]{6}|[0-9a-fA-F]{3})\b/hexmap($1)/ge;
  $v =~ s/rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*(,\s*[\d.]+\s*)?\)/my @n=adj($1,$2,$3); defined $4 ? "rgba($n[0], $n[1], $n[2]$4)" : sprintf('#%02x%02x%02x',@n)/ge;
  $v =~ s/\b(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*$/my @n=adj($1,$2,$3); "$n[0], $n[1], $n[2]"/e if $o =~ /^\s*\d+\s*,\s*\d+\s*,\s*\d+\s*$/; # --bs-*-rgb
  return $v eq $o ? undef : $v; }
my $PROP = qr/^(?:color|background|background-color|border(?:-(?:top|right|bottom|left))?(?:-color)?|border-color|outline(?:-color)?|box-shadow|fill|stroke|caret-color|text-decoration-color|--[\w-]+)$/;
local $/; my @out;
for my $f (@ARGV) { open my $F,'<',$f or die; my $css=<$F>; close $F; $css =~ s{/\*.*?\*/}{}gs;
  $css =~ s/\@(?:charset|import)[^;]*;//g;
  my @stack; my $pos=0;
  while ($css =~ /\G\s*([^{}]*?)\s*([{}])/gc) { my($pre,$br)=($1,$2);
    if ($br eq '}') { pop @stack; next }
    # pre = selector; look ahead: is this a block of declarations (no nested {) ?
    my $start=pos($css);
    if ($pre =~ /^@/ ) { push @stack,$pre; next }
    my $end=index($css,'}',$start); my $nb=index($css,'{',$start);
    if ($nb!=-1 && $nb<$end) { push @stack,$pre; next }   # nested (rare)
    my $body=substr($css,$start,$end-$start); pos($css)=$end+1;
    next if grep{/^\@(-webkit-)?keyframes/}@stack;
    my @d;
    for my $decl (split /;/,$body) { next unless $decl =~ /^\s*([\w-]+)\s*:\s*(.+?)\s*$/s; my($p,$v)=($1,$2);
      next unless $p =~ $PROP; next if $v =~ /url\(|var\(/ && $v !~ /#|rgb/; next if $v =~ /url\(/;
      my $nv=conv($v); push @d,"$p: $nv" if defined $nv; }
    next unless @d; my $sel=$pre; $sel=~s/\s+/ /g;
    my $rule="$sel { ".join('; ',@d)." }";
    my @media=grep{/^\@media|^\@supports/}@stack;
    $rule = join('',map{"$_ { "}@media).$rule.(' }' x @media) if @media;
    push @out,$rule;
  }
}
print join("\n",@out),"\n";
