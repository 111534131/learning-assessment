
import { GoogleGenAI, Type } from "@google/genai";
import { Question, Difficulty } from "../types";

export class GeminiService {
  private ai: GoogleGenAI;

  constructor() {
    this.ai = new GoogleGenAI({ apiKey: process.env.API_KEY as string });
  }

  async generateQuestions(topic: string, count: number = 5): Promise<Question[]> {
    const response = await this.ai.models.generateContent({
      model: "gemini-3-pro-preview",
      contents: `請針對主題「${topic}」生成 ${count} 個選擇題。內容需包含題目、四個選項、正確答案索引(0-3)、難度(EASY, MEDIUM, HARD)及分類。`,
      config: {
        thinkingConfig: { thinkingBudget: 16000 },
        responseMimeType: "application/json",
        responseSchema: {
          type: Type.ARRAY,
          items: {
            type: Type.OBJECT,
            properties: {
              content: { type: Type.STRING },
              options: { 
                type: Type.ARRAY, 
                items: { type: Type.STRING },
                description: "Array of exactly 4 strings"
              },
              correctAnswer: { type: Type.INTEGER },
              difficulty: { type: Type.STRING },
              category: { type: Type.STRING },
              codeSnippet: { type: Type.STRING }
            },
            required: ["content", "options", "correctAnswer", "difficulty", "category"]
          }
        }
      }
    });

    try {
      const data = JSON.parse(response.text);
      return data.map((q: any, idx: number) => ({
        ...q,
        id: `ai-${Date.now()}-${idx}`
      }));
    } catch (e) {
      console.error("Failed to parse Gemini response", e);
      return [];
    }
  }

  async analyzePerformance(records: any[]): Promise<string> {
    const summary = JSON.stringify(records);
    const response = await this.ai.models.generateContent({
      model: "gemini-3-flash-preview",
      contents: `分析以下學生的測驗紀錄並給予老師教學建議。內容包含平均表現、最常錯的題目類型、以及後續加強的方向：\n${summary}`
    });
    return response.text;
  }
}
