const builderLink = (() => {
 for(const p of items) p.specs={...PC.sample(p),...PC.specs(p)};
 return {check: parts=>PC.evaluate(parts,liveRules ?? PC.defaults),connected:()=>true};
})();