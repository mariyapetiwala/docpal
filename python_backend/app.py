from flask import Flask, request, jsonify
from flask_cors import CORS

app = Flask(__name__)
CORS(app)

@app.route('/analyze', methods=['POST'])
def analyze():
    # In the future, this will extract text from the file/image and run OpenAI API.
    # For now, we return dummy structured logic as requested.
    result = {
        "summary": "Hemoglobin is low",
        "abnormal": "Low Hemoglobin",
        "suggestions": "Increase iron intake and consult doctor"
    }
    return jsonify(result)

@app.route('/chatbot', methods=['POST'])
def chatbot():
    data = request.json
    message = data.get('message', '').lower()
    history = data.get('history', [])
    
    # 0. Safety Detection (Priority #1)
    safety_triggers = ['quit', 'hopeless', 'handle this', 'end it', 'give up', 'die', 'suicide']
    if any(trigger in message for trigger in safety_triggers):
        res = "You're not alone. It might help to talk to someone. I'm here to support you in every way possible."
        return jsonify({"response": res, "safety_alert": True})

    # 1. Identify current topic
    topic = None
    if any(word in message for word in ['sad','depressed', 'unhappy', 'miserable']): topic = 'sadness'
    elif any(word in message for word in ['tired', 'exhausted', 'drained']): topic = 'tiredness'
    elif any(word in message for word in ['angry', 'frustrated', 'annoyed', 'mad']): topic = 'anger'
    elif any(word in message for word in ['alone', 'lonely', 'nobody']): topic = 'loneliness'
    elif any(word in message for word in ['stress', 'anxious', 'worried', 'overwhelmed']): topic = 'stress'
    elif any(word in message for word in ['happy', 'good', 'better', 'great', 'excellent']): topic = 'happiness'
    elif any(word in message for word in ['motivation', 'inspire', 'encourage', 'push']): topic = 'motivation'

    # 2. Context Logic: If message is very short/vague, check history
    if not topic and len(message.split()) <= 3:
        # Look back at last user message in history
        last_user_msg = reversed(history)
        last_user_msg = next((m['text'].lower() for m in last_user_msg if m['side'] == 'user'), None)
        if last_user_msg:
            if any(word in last_user_msg for word in ['sad', 'depressed', 'unhappy']): topic = 'sadness'
            elif any(word in last_user_msg for word in ['tired', 'exhausted']): topic = 'tiredness'
            elif any(word in last_user_msg for word in ['angry', 'frustrated']): topic = 'anger'
            elif any(word in last_user_msg for word in ['alone', 'lonely']): topic = 'loneliness'
            elif any(word in last_user_msg for word in ['stress', 'anxious']): topic = 'stress'
            elif any(word in last_user_msg for word in ['motivation', 'inspire']): topic = 'motivation'

    # 3. Generate Response
    if topic == 'sadness':
        res = "I'm really sorry you're feeling this way. It's perfectly okay to feel down sometimes. Your feelings are valid, and I'm here to listen to anything you want to share."
        if "why" in message: res = "Feeling sad can happen for many reasons, or sometimes for no clear reason at all. What's important is that you're being honest with yourself. I'm here to support you."
    elif topic == 'tiredness':
        res = "It sounds like you're carrying a lot right now. It's okay to feel tired. Please remember to be kind to yourself and take the rest you need."
    elif topic == 'anger':
        res = "I hear your frustration. It's completely natural to feel angry when things are difficult. Try taking a few slow, deep breaths—I'm here for you."
    elif topic == 'loneliness':
        res = "I'm really sorry you're feeling this way. You don't have to go through it alone. I'm here to listen and support you in any way I can."
    elif topic == 'stress':
        res = "It sounds like you're going through a lot. Take a slow, deep breath. You don't have to tackle everything at once."
        if "how" in message: res = "To manage stress, try focusing on just one small task, or take a 5-minute break to breathe. You're doing a great job just by showing up."
    elif topic == 'happiness':
        res = "That's wonderful! It's so heartening to see you're having a positive moment. Keep nurturing that healthy routine!"
    elif topic == 'motivation':
        res = "You've got this! Remember that every big journey starts with a single small step. I believe in your ability to keep moving forward. What's one tiny goal we can focus on today?"
    elif any(word in message for word in ['pain', 'sick', 'doctor', 'medicine', 'diagnosis']):
        res = "I hear your concern about your physical health. While I'm here for emotional support, I cannot provide medical advice. Please consult with a healthcare professional."
    else:
        res = "I understand. Thank you for sharing that with me. Tell me more about what's on your mind—I'm here to listen and support you."

    return jsonify({"response": res})

if __name__ == '__main__':
    app.run(port=5000)
