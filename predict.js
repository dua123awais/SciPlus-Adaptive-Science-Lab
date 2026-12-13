function topic(text){
 const words=(text.toLowerCase().match(/[a-z]+/g)||[]).filter(w=>!sciModel.stop.includes(w))
 let best=-Infinity,answer='other'
 for(const [name,table] of Object.entries(sciModel.weights)){
  let score=0
  for(const w of words)if(Object.prototype.hasOwnProperty.call(table,w))score+=table[w]
  if(score>best){best=score;answer=name}
  else if(score===best)answer='other'
 }
 return answer
}
function routeQuestion(){
 const q=document.getElementById('scienceQuestion').value.trim()
 const hintsByTopic={
 flow:['Physics • Flow speed','Set inlet speed to 1 m/s. Compare throat diameters of 8 cm and 4 cm. If area drops to one quarter, what must happen to speed to keep the same flow rate?'],
 pressure:['Physics • Static pressure','Keep the inlet conditions fixed. Narrow the throat and watch the pressure reading. At equal height, how does the rise in kinetic energy per volume affect static pressure?'],
 phase:['Chemistry • State changes','Compare water at −5, 20 and 110 °C at atmospheric pressure. Which transitions would you see if you reversed the temperature change?'],
 motion:['Chemistry • Particle motion','Compare the dots at −10 and 25 °C. Can they change neighbours? Watch for vibration even in the solid.'],
 gas:['Chemistry • Gas law','Select 120 °C. Keep particle count fixed and reduce the volume from 4 L to 2 L. How does the pressure change?'],
 other:['Please clarify','Try a question about flow speed, static pressure, state changes, particles or the gas law. Ask your teacher for help with other topics.']}
 const [name,hint]=hintsByTopic[outsideLesson(q)?'other':topic(q)]
 document.getElementById('topicResult').textContent=name+' — '+hint
}
